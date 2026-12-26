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
     * Mulai bulan ini (Y-m) jadwal dibagi dengan BalancedScheduleAllocator (beban per hari rata,
     * jarak antar bulan 3 sampai 5 minggu). Bulan sebelumnya tetap memakai putaran urutan impor lama,
     * jadi tanggal yang sudah berjalan tidak berubah.
     */
    public const BALANCED_FROM = '2027-02';

    public static function usesBalancedAllocation(int $year, int $month): bool
    {
        return sprintf('%04d-%02d', $year, $month) >= self::BALANCED_FROM;
    }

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
            $query = ScheduleOccurrence::where('period_year', $date->year)
                ->where('period_month', $date->month);

            if (self::usesBalancedAllocation($date->year, $date->month)) {
                // Pembagian baru: hanya jadwal ini yang disusun ulang, mesin lain tidak bergeser.
                $query->where('schedule_id', $schedule->id)->delete();
            } else {
                $query->whereIn('machine_id', $machineIds)->delete();
            }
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
    public function activeSchedulesForCity(string $kota)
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

        $workingDays = $this->workingDaysFor($year, $month);

        if (empty($workingDays)) {
            return [];
        }

        $balanced = self::usesBalancedAllocation($year, $month)
            ? $this->allocateBalanced($kota, $year, $month, $pending, $workingDays)
            : null;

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
            $dueDates = $balanced !== null
                ? array_map(fn ($d) => Carbon::parse($d), $balanced[$schedule->id] ?? [])
                : $this->idealDatesForSchedule($order, $interval, $workingDays, $midPoint);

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
     * Hari kerja satu bulan (Senin sampai Sabtu, tanpa libur nasional).
     *
     * @return Carbon[]
     */
    public function workingDaysFor(int $year, int $month): array
    {
        $holidays = $this->getHolidaySet($year);
        $workingDays = [];
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $day = Carbon::create($year, $month, $d);
            if (!$day->isSunday() && !isset($holidays[$day->toDateString()])) {
                $workingDays[] = $day;
            }
        }
        return $workingDays;
    }

    /**
     * Pembagian rata untuk jadwal yang belum punya tanggal di bulan ini. Beban awal per hari diambil
     * dari jadwal kota yang sudah ada, tanggal terakhir tiap jadwal dari bulan-bulan sebelumnya.
     *
     * @return array<string, string[]> schedule_id => tanggal (Y-m-d)
     */
    protected function allocateBalanced(string $kota, int $year, int $month, $pending, array $workingDays): array
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();

        $prev = ScheduleOccurrence::whereIn('schedule_id', $pending->pluck('id'))
            ->whereDate('due_date', '<', $monthStart->toDateString())
            ->selectRaw('schedule_id, MAX(due_date) as last_due')
            ->groupBy('schedule_id')
            ->pluck('last_due', 'schedule_id');

        $load = ScheduleOccurrence::query()
            ->join('machines', 'machines.id', '=', 'schedule_occurrences.machine_id')
            ->where('machines.kota', $kota)
            ->where('schedule_occurrences.period_year', $year)
            ->where('schedule_occurrences.period_month', $month)
            ->selectRaw('schedule_occurrences.due_date as d, COUNT(*) as c')
            ->groupBy('schedule_occurrences.due_date')
            ->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->d, 0, 10) => (int) $r->c])
            ->all();

        $fallbackOrder = 0;
        $items = $pending->map(fn ($s) => [
            'id' => $s->id,
            'interval' => (int) $s->interval_days,
            'prev' => isset($prev[$s->id]) ? Carbon::parse($prev[$s->id])->startOfDay() : null,
            'order' => $s->machine->import_order ?? (100000 + ++$fallbackOrder),
        ])->all();

        return (new BalancedScheduleAllocator())->allocate($workingDays, $items, $load)['dates'];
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
        $list = Cache::get($cacheKey);
        if ($list === null) {
            $list = [];
            try {
                $response = Http::timeout(10)->get("https://api-hari-libur.vercel.app/api?year={$year}");
                if ($response->successful()) {
                    $list = $response->json('data', []);
                    // Hanya hasil yang berhasil disimpan; kegagalan API tidak boleh membuat daftar kosong menempel 24 jam.
                    Cache::put($cacheKey, $list, now()->addHours(24));
                }
            } catch (\Exception $e) {
                // API tidak terjangkau: untuk sementara anggap tidak ada libur, tanpa menyimpan hasil kosong.
            }
        }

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
