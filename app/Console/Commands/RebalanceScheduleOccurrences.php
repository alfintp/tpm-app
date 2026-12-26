<?php

namespace App\Console\Commands;

use App\Models\MaintenanceRecord;
use App\Models\ScheduleOccurrence;
use App\Services\BalancedScheduleAllocator;
use App\Services\ScheduleOccurrenceGenerator;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pratinjau dan penerapan pembagian jadwal merata mulai bulan tertentu.
 *
 *   php artisan schedules:rebalance                 pratinjau saja, tidak mengubah data
 *   php artisan schedules:rebalance --from=2027-02 --months=4
 *   php artisan schedules:rebalance --apply         ganti jadwal bulan-bulan itu (minta konfirmasi)
 *
 * Bulan sebelum --from tidak disentuh. Hanya baris schedule_occurrences yang diganti;
 * laporan, approval, dan data lain tidak diubah.
 */
class RebalanceScheduleOccurrences extends Command
{
    protected $signature = 'schedules:rebalance
        {--from=2027-02 : Bulan awal (Y-m)}
        {--months=4 : Jumlah bulan yang dihitung}
        {--apply : Simpan hasilnya (tanpa opsi ini hanya pratinjau)}';

    protected $description = 'Pratinjau atau terapkan pembagian jadwal maintenance yang merata per kota.';

    public function handle(ScheduleOccurrenceGenerator $generator): int
    {
        $from = Carbon::createFromFormat('Y-m-d', $this->option('from') . '-01')->startOfDay();
        $months = max(1, (int) $this->option('months'));
        $allocator = new BalancedScheduleAllocator();
        $plan = []; // list of rows to insert
        $periods = [];

        foreach (['sby', 'pasuruan'] as $kota) {
            $schedules = $generator->activeSchedulesForCity($kota);
            if ($schedules->isEmpty()) {
                continue;
            }

            // Tanggal terakhir sebelum bulan awal, diambil dari data sekarang (bulan lama tidak diubah).
            $last = ScheduleOccurrence::whereIn('schedule_id', $schedules->pluck('id'))
                ->whereDate('due_date', '<', $from->toDateString())
                ->selectRaw('schedule_id, MAX(due_date) as last_due')
                ->groupBy('schedule_id')
                ->pluck('last_due', 'schedule_id')
                ->map(fn ($d) => Carbon::parse($d)->startOfDay())
                ->all();

            $this->newLine();
            $this->info(strtoupper($kota) . ': ' . $schedules->count() . ' jadwal aktif');

            for ($i = 0; $i < $months; $i++) {
                $month = $from->copy()->addMonthsNoOverflow($i);
                $days = $generator->workingDaysFor($month->year, $month->month);
                $fallback = 0;
                $items = $schedules->map(fn ($s) => [
                    'id' => $s->id,
                    'interval' => (int) $s->interval_days,
                    'prev' => $last[$s->id] ?? null,
                    'order' => $s->machine->import_order ?? (100000 + ++$fallback),
                ])->all();

                $result = $allocator->allocate($days, $items);
                $periods["{$month->year}-{$month->month}"] = [$month->year, $month->month];

                $perDay = [];
                foreach ($days as $d) {
                    $perDay[$d->format('d')] = $result['load'][$d->toDateString()] ?? 0;
                }
                $gaps = [];
                foreach ($schedules as $s) {
                    $dates = $result['dates'][$s->id] ?? [];
                    if ((int) $s->interval_days >= 21 && isset($last[$s->id], $dates[0])) {
                        $gaps[] = $last[$s->id]->diffInDays(Carbon::parse($dates[0]));
                    }
                    foreach ($dates as $date) {
                        $plan[] = [
                            'id' => (string) Str::uuid(),
                            'schedule_id' => $s->id,
                            'machine_id' => $s->machine_id,
                            'period_year' => $month->year,
                            'period_month' => $month->month,
                            'due_date' => $date,
                            'original_date' => $date,
                            'is_shifted' => false,
                        ];
                    }
                    if (!empty($dates)) {
                        $last[$s->id] = Carbon::parse(end($dates))->startOfDay();
                    }
                }

                $this->line(sprintf(
                    '  %s  jadwal=%d  hari=%d  per hari: min %d, maks %d%s%s',
                    $month->format('Y-m'),
                    array_sum($perDay),
                    count($perDay),
                    min($perDay),
                    max($perDay),
                    $gaps ? sprintf('  jarak dari bulan lalu (1x sebulan): %d sampai %d hari', min($gaps), max($gaps)) : '',
                    $result['relaxed'] ? "  dilonggarkan={$result['relaxed']}" : ''
                ));
                $this->line('    ' . collect($perDay)->map(fn ($c, $d) => "$d:$c")->implode(' '));
            }
        }

        if (!$this->option('apply')) {
            $this->newLine();
            $this->comment('Pratinjau saja, data tidak diubah. Tambahkan --apply untuk menyimpan.');
            return self::SUCCESS;
        }

        $startKey = $from->year * 12 + $from->month;
        $blocked = MaintenanceRecord::whereDate('scheduled_period_date', '>=', $from->toDateString())->count();
        if ($blocked > 0) {
            $this->error("Dibatalkan: sudah ada {$blocked} laporan untuk jadwal sejak {$from->toDateString()}.");
            return self::FAILURE;
        }

        if (!$this->confirm('Ganti semua jadwal sejak ' . $from->format('Y-m') . " dengan hasil di atas? Jadwal sebelum bulan itu tidak berubah.")) {
            $this->warn('Dibatalkan.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($plan, $startKey) {
            ScheduleOccurrence::whereRaw('(period_year * 12 + period_month) >= ?', [$startKey])->delete();
            $now = now();
            foreach (array_chunk($plan, 500) as $chunk) {
                ScheduleOccurrence::insert(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });

        $this->info(count($plan) . ' jadwal disimpan.');
        return self::SUCCESS;
    }
}
