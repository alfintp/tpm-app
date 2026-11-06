<?php

namespace App\Services;

use App\Models\MaintenanceSchedule;
use App\Models\ScheduleOccurrence;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Generates canonical maintenance due dates ("occurrences") for each machine's active
 * schedule, one calendar month at a time, independently per city (sby / pasuruan).
 *
 * Core principle: machines are distributed evenly across WORKING DAYS ONLY.
 * Sundays and national holidays never get assignments — machines that would
 * have fallen on those days are wrapped to the next available working day in
 * the round-robin cycle, keeping every working day's load as balanced as possible.
 */
class ScheduleOccurrenceGenerator
{
    /**
     * Generate occurrences for the current month and the following 5 months
     * (6-month rolling window), for every city. Safe to run repeatedly —
     * machine/month pairs that already have occurrences are skipped.
     */
    public function generateUpcoming(): void
    {
        $now = Carbon::now();
        for ($i = 0; $i < 6; $i++) {
            $date = $now->copy()->addMonthsNoOverflow($i);
            $this->generateForMonth($date->year, $date->month);
        }
    }

    /**
     * Generate the current + next 5 months' occurrences (6-month window)
     * for a single city only. Used right after a machine is created or
     * imported so newly added machines are scheduled immediately without
     * waiting for the daily cron.
     */
    public function generateUpcomingForCity(string $kota): void
    {
        // Load the city's schedules once and reuse them for every month.
        $schedules = $this->activeSchedulesForCity($kota);
        if ($schedules->isEmpty()) {
            return;
        }

        $now = Carbon::now();
        $nextDue = [];
        for ($i = 0; $i < 6; $i++) {
            $date = $now->copy()->addMonthsNoOverflow($i);
            // Later months override earlier ones (same end result as syncing after every month).
            $nextDue = $this->generateForCityMonth($kota, $date->year, $date->month, $schedules) + $nextDue;
        }

        $this->syncNextDueDates($schedules, $nextDue);
    }

    /**
     * Delete ALL occurrences and regenerate from scratch for current + next month.
     * Use after changing the algorithm or when a full re-balance is needed.
     */
    public function regenerateAll(): void
    {
        ScheduleOccurrence::query()->delete();
        $this->generateUpcoming();
    }

    /**
     * On-demand generation triggered by user page access.
     * Uses a cache flag (6-hour TTL) to avoid redundant DB checks on every request.
     * Safe to call frequently — if cache is fresh, returns immediately.
     * If cache expired, runs generateUpcoming() (idempotent — skips months already generated).
     */
    public function ensureGenerated(): void
    {
        $cacheKey = 'schedule_generation_checked';
        if (Cache::has($cacheKey)) {
            return;
        }

        $this->generateUpcoming();

        Cache::put($cacheKey, true, now()->addDay());
    }

    /**
     * Delete future (today onward) occurrences for a single schedule and
     * regenerate its current + next month occurrences. Used when a schedule's
     * interval or active state changes so stale assignments don't linger.
     */
    public function regenerateForSchedule(MaintenanceSchedule $schedule): void
    {
        $machine = $schedule->machine;
        if (!$machine) {
            return;
        }

        // Delete all occurrences for this machine's city for the 6-month window
        // so the round-robin can rebalance properly.
        $machineIds = \App\Models\Machine::where('kota', $machine->kota)->pluck('id');
        $now = Carbon::now();
        for ($i = 0; $i < 6; $i++) {
            $date = $now->copy()->addMonthsNoOverflow($i);
            ScheduleOccurrence::whereIn('machine_id', $machineIds)
                ->where('period_year', $date->year)
                ->where('period_month', $date->month)
                ->delete();
        }

        $this->generateUpcomingForCity($machine->kota);
    }

    protected function generateForMonth(int $year, int $month): void
    {
        foreach (['sby', 'pasuruan'] as $kota) {
            $schedules = $this->activeSchedulesForCity($kota);
            if ($schedules->isEmpty()) {
                continue;
            }
            $this->syncNextDueDates(
                $schedules,
                $this->generateForCityMonth($kota, $year, $month, $schedules)
            );
        }
    }

    /**
     * Active schedules of a city ordered by import_order, each with its machine loaded.
     */
    protected function activeSchedulesForCity(string $kota)
    {
        return MaintenanceSchedule::with('machine')
            ->where('is_active', true)
            ->whereHas('machine', fn ($q) => $q->where('kota', $kota))
            ->get()
            ->filter(fn ($s) => $s->machine !== null)
            ->sortBy(fn ($s) => $s->machine->import_order ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Generate one city's occurrences for a month with a constant number of queries
     * (one existence check + chunked bulk inserts).
     *
     * @param  \Illuminate\Support\Collection|null $schedules preloaded active schedules of the city
     * @return array<string, string> schedule_id => earliest due date (Y-m-d) generated in this call
     */
    protected function generateForCityMonth(string $kota, int $year, int $month, $schedules = null): array
    {
        $schedules ??= $this->activeSchedulesForCity($kota);

        if ($schedules->isEmpty()) {
            return [];
        }

        // Skip schedules that already have occurrences generated for this month.
        $alreadyGenerated = ScheduleOccurrence::whereIn('schedule_id', $schedules->pluck('id'))
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->distinct()
            ->pluck('schedule_id')
            ->flip();

        $pending = $schedules->reject(fn ($s) => $alreadyGenerated->has($s->id))->values();

        if ($pending->isEmpty()) {
            return [];
        }

        $holidays = $this->getHolidaySet($year);

        // Build the list of all working days in this month (Mon-Sat, no holidays).
        $workingDays = [];
        $date = Carbon::create($year, $month, 1);
        $daysInMonth = $date->daysInMonth;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $day = Carbon::create($year, $month, $d);
            if (!$day->isSunday() && !isset($holidays[$day->toDateString()])) {
                $workingDays[] = $day;
            }
        }

        if (empty($workingDays)) {
            return [];
        }

        // Split working days into first half (weeks 1-2) and second half (weeks 3-4+)
        // for 2x/month schedules.  The split point is the middle working day.
        $midPoint = intdiv(count($workingDays), 2);

        $now = now();
        $rows = [];
        $earliest = [];
        $fallbackOrder = 0;
        foreach ($pending as $schedule) {
            $order = $schedule->machine->import_order ?? (100000 + ++$fallbackOrder);
            $interval = (int) $schedule->interval_days;
            $dueDates = $this->idealDatesForSchedule(
                $order, $interval, $workingDays, $midPoint
            );

            foreach ($dueDates as $date) {
                $dateString = $date->toDateString();
                $rows[] = [
                    'id'            => (string) Str::uuid(),
                    'schedule_id'   => $schedule->id,
                    'machine_id'    => $schedule->machine_id,
                    'period_year'   => $year,
                    'period_month'  => $month,
                    'due_date'      => $dateString,
                    'original_date' => $dateString,
                    'is_shifted'    => false,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];

                if (!isset($earliest[$schedule->id]) || $dateString < $earliest[$schedule->id]) {
                    $earliest[$schedule->id] = $dateString;
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            ScheduleOccurrence::insert($chunk);
        }

        return $earliest;
    }

    /**
     * Keep each schedule's next_due_date in sync with its earliest generated occurrence.
     * Only schedules whose value actually changes are written.
     *
     * @param \Illuminate\Support\Collection $schedules
     * @param array<string, string> $nextDue schedule_id => Y-m-d
     */
    protected function syncNextDueDates($schedules, array $nextDue): void
    {
        foreach ($schedules as $schedule) {
            $target = $nextDue[$schedule->id] ?? null;
            if ($target === null) {
                continue;
            }

            $current = $schedule->next_due_date;
            $current = $current instanceof \DateTimeInterface
                ? $current->format('Y-m-d')
                : substr((string) $current, 0, 10);

            if ($current !== $target) {
                MaintenanceSchedule::where('id', $schedule->id)->update(['next_due_date' => $target]);
            }
        }
    }

    /**
     * Assign due date(s) for a schedule based on import order, using only working days.
     *
     * @param Carbon[] $workingDays  all working days in the month (sorted ascending)
     * @param int      $midPoint     index splitting first half / second half
     * @return Carbon[]
     */
    protected function idealDatesForSchedule(int $order, int $interval, array $workingDays, int $midPoint): array
    {
        $count = count($workingDays);

        // 1x/month (interval >= 21): round-robin across all working days.
        // Row 1 -> working day 1, row 2 -> working day 2, ..., wraps around.
        if ($interval >= 21) {
            $idx = ($order - 1) % $count;
            return [$workingDays[$idx]];
        }

        // 2x/month (interval 10-20): one date in the first half, one in the second half.
        // Odd row order -> first half slot + second half slot (consistent week-pair).
        // Even row order -> offset by 1 in each half so machines don't all land on the same day.
        if ($interval >= 10) {
            $firstHalf = array_slice($workingDays, 0, $midPoint);
            $secondHalf = array_slice($workingDays, $midPoint);

            if (empty($firstHalf)) $firstHalf = [$workingDays[0]];
            if (empty($secondHalf)) $secondHalf = [end($workingDays)];

            $idx1 = ($order - 1) % count($firstHalf);
            $idx2 = ($order - 1) % count($secondHalf);

            return [$firstHalf[$idx1], $secondHalf[$idx2]];
        }

        // <10 days (e.g. weekly): 4 occurrences spread evenly across the working days.
        $quarter = max(1, intdiv($count, 4));
        $dates = [];
        for ($i = 0; $i < 4; $i++) {
            $idx = min(($i * $quarter + ($order - 1)) % $count, $count - 1);
            $dates[] = $workingDays[$idx];
        }
        return $dates;
    }

    /**
     * @return array<string, bool> map of 'YYYY-MM-DD' => true for national holidays
     */
    protected function getHolidaySet(int $year): array
    {
        $cacheKey = "holidays_{$year}";
        $list = Cache::remember($cacheKey, now()->addHours(24), function () use ($year) {
            try {
                $response = Http::timeout(10)->get("https://api-hari-libur.vercel.app/api?year={$year}");
                if ($response->successful()) {
                    return $response->json('data', []);
                }
            } catch (\Exception $e) {
                // Ignore — fall back to no known holidays if the API is unreachable.
            }
            return [];
        });

        $map = [];
        foreach ((array) $list as $holiday) {
            $date = is_array($holiday) ? ($holiday['date'] ?? null) : ($holiday->date ?? null);
            if ($date) {
                $map[$date] = true;
            }
        }
        return $map;
    }
}
