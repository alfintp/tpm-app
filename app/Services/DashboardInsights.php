<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi read-only untuk tab "Ringkasan" dan "Rekap" di Dashboard.
 *
 * Prinsip performa: tiap metode memakai query teragregasi (GROUP BY) dengan jumlah
 * query konstan, tidak ada query per baris/mesin/user, dan tidak memuat model Eloquent.
 *
 * Zona waktu: kolom `timestamp` (created_at, decided_at) disimpan UTC, sedangkan kolom
 * tanggal bisnis (maintenance_date, scheduled_period_date, due_date, used_at) disimpan
 * sebagai tanggal lokal. Batas periode dihitung di WIB lalu dikonversi bila perlu.
 */
class DashboardInsights
{
    public const TZ = 'Asia/Jakarta';

    private const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    private const DAYS_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    // ─────────────────────────────────────────────────────────────────────────
    // Periode
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @param string      $type 'week' (Senin–Minggu, hari kerja Senin–Sabtu) atau 'month'
     * @param string|null $date tanggal mana pun di dalam periode (Y-m-d), default hari ini (WIB)
     */
    public function period(string $type, ?string $date = null): array
    {
        $ref = $date ? Carbon::createFromFormat('Y-m-d', $date, self::TZ)->startOfDay() : Carbon::now(self::TZ)->startOfDay();
        $today = Carbon::now(self::TZ)->startOfDay();

        if ($type === 'month') {
            $start = $ref->copy()->startOfMonth();
            $end = $ref->copy()->endOfMonth()->startOfDay();
            $label = self::MONTHS[$start->month - 1] . ' ' . $start->year;
            $sub = 'Seluruh hari dalam bulan';
            $prev = $start->copy()->subMonthNoOverflow()->toDateString();
            $next = $start->copy()->addMonthNoOverflow()->toDateString();
        } else {
            $type = 'week';
            $start = $ref->copy()->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->addDays(6);
            $label = $this->rangeLabel($start, $start->copy()->addDays(5));
            $sub = 'Senin – Sabtu (hari kerja)';
            $prev = $start->copy()->subWeek()->toDateString();
            $next = $start->copy()->addWeek()->toDateString();
        }

        return [
            'type' => $type,
            'label' => $label,
            'sublabel' => $sub,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'prev_date' => $prev,
            'next_date' => $next,
            'is_current' => $today->betweenIncluded($start, $end),
            'has_next' => $start->copy()->addDays($type === 'week' ? 7 : $start->daysInMonth)->lte($today),
        ];
    }

    private function rangeLabel(Carbon $a, Carbon $b): string
    {
        if ($a->month === $b->month) {
            return $a->day . ' – ' . $b->day . ' ' . self::MONTHS_SHORT[$b->month - 1] . ' ' . $b->year;
        }
        return $a->day . ' ' . self::MONTHS_SHORT[$a->month - 1] . ' – ' . $b->day . ' ' . self::MONTHS_SHORT[$b->month - 1] . ' ' . $b->year;
    }

    /** Batas periode (tanggal lokal) → rentang timestamp UTC untuk kolom created_at/decided_at. */
    private function utcRange(string $start, string $end): array
    {
        return [
            Carbon::createFromFormat('Y-m-d', $start, self::TZ)->startOfDay()->utc()->format('Y-m-d H:i:s'),
            Carbon::createFromFormat('Y-m-d', $end, self::TZ)->endOfDay()->utc()->format('Y-m-d H:i:s'),
        ];
    }

    private function pct($part, $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Kepatuhan jadwal
    // ─────────────────────────────────────────────────────────────────────────

    private function rejectedRecordFilter(): \Closure
    {
        return fn ($q) => $q->select(DB::raw(1))->from('approvals as a')
            ->whereColumn('a.record_id', 'r.id')->where('a.decision', 'rejected');
    }

    /**
     * Hasil jadwal per bulan & kota dalam rentang tanggal.
     *  - tepat waktu / terlambat: dari laporan terjadwal (yang tidak ditolak)
     *  - terlewat / akan datang: dari jadwal (occurrence) yang belum punya laporan
     * Hybrid ini membuat bulan sebelum fitur jadwal ada (Juli 2026) tetap terhitung.
     *
     * @return Collection<string, object> kunci "YYYY-MM|kota"
     */
    private function outcomes(string $start, string $end, ?string $city): Collection
    {
        $today = Carbon::now(self::TZ)->toDateString();

        $doneSub = DB::table('maintenance_records as r')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->where('r.status', 'completed')
            ->where('r.is_unscheduled', 0)
            ->whereBetween('r.scheduled_period_date', [$start, $end])
            ->whereNotExists($this->rejectedRecordFilter())
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('r.schedule_id', 'r.scheduled_period_date', 'm.kota')
            ->selectRaw('r.schedule_id, r.scheduled_period_date as d, m.kota, MIN(r.is_late) as min_late');

        $done = DB::query()->fromSub($doneSub, 'x')
            ->selectRaw("DATE_FORMAT(d, '%Y-%m') as ym, kota, SUM(min_late = 0) as on_time, SUM(min_late = 1) as late")
            ->groupBy('ym', 'kota')
            ->get();

        $reported = DB::table('maintenance_records as r')
            ->where('r.status', 'completed')
            ->where('r.is_unscheduled', 0)
            ->whereBetween('r.scheduled_period_date', [$start, $end])
            ->whereNotExists($this->rejectedRecordFilter())
            ->select('r.schedule_id', 'r.scheduled_period_date')
            ->distinct();

        $occ = DB::table('schedule_occurrences as o')
            ->join('machines as m', 'm.id', '=', 'o.machine_id')
            ->join('maintenance_schedules as s', 's.id', '=', 'o.schedule_id')
            ->leftJoinSub($reported, 'd', fn ($j) => $j->on('d.schedule_id', '=', 'o.schedule_id')->on('d.scheduled_period_date', '=', 'o.due_date'))
            ->where('s.is_active', 1)
            ->where('m.status', '!=', 'inactive')
            ->whereBetween('o.due_date', [$start, $end])
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->selectRaw(
                "DATE_FORMAT(o.due_date, '%Y-%m') as ym, m.kota, COUNT(*) as occ_total,
                 SUM(d.schedule_id IS NULL AND o.due_date < ?) as missed,
                 SUM(d.schedule_id IS NULL AND o.due_date >= ?) as upcoming",
                [$today, $today]
            )
            ->groupBy('ym', 'm.kota')
            ->get();

        $merged = collect();
        foreach ($done as $row) {
            $merged["{$row->ym}|{$row->kota}"] = (object) [
                'ym' => $row->ym, 'kota' => $row->kota,
                'on_time' => (int) $row->on_time, 'late' => (int) $row->late,
                'missed' => 0, 'upcoming' => 0, 'occ_total' => 0,
            ];
        }
        foreach ($occ as $row) {
            $key = "{$row->ym}|{$row->kota}";
            $item = $merged[$key] ?? (object) ['ym' => $row->ym, 'kota' => $row->kota, 'on_time' => 0, 'late' => 0, 'missed' => 0, 'upcoming' => 0, 'occ_total' => 0];
            $item->missed = (int) $row->missed;
            $item->upcoming = (int) $row->upcoming;
            $item->occ_total = (int) $row->occ_total;
            $merged[$key] = $item;
        }

        return $merged;
    }

    private function outcomeTotals(iterable $rows): array
    {
        $t = ['on_time' => 0, 'late' => 0, 'missed' => 0, 'upcoming' => 0, 'occ_total' => 0];
        foreach ($rows as $r) {
            foreach ($t as $k => $_) {
                $t[$k] += (int) $r->{$k};
            }
        }
        $due = $t['on_time'] + $t['late'] + $t['missed']; // jadwal yang sudah jatuh tempo
        return $t + [
            'due' => $due,
            'on_time_rate' => $this->pct($t['on_time'], $due),
            'done_rate' => $this->pct($t['on_time'] + $t['late'], $due),
            'has_schedule' => $t['occ_total'] > 0,
        ];
    }

    /**
     * Kepatuhan untuk periode yang dipilih (bulan atau minggu), plus tren 6 bulan
     * yang berakhir di bulan periode itu dan pembanding periode sebelumnya.
     */
    public function complianceTrend(?string $city, int $months, array $period): array
    {
        $anchor = Carbon::parse($period['start'], self::TZ)->startOfMonth();
        $first = $anchor->copy()->subMonthsNoOverflow($months - 1);
        $trendRows = $this->outcomes($first->toDateString(), $anchor->copy()->endOfMonth()->toDateString(), $city);

        $list = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $first->copy()->addMonthsNoOverflow($i);
            $key = $m->format('Y-m');
            $list[] = ['key' => $key, 'label' => self::MONTHS_SHORT[$m->month - 1], 'full_label' => self::MONTHS[$m->month - 1] . ' ' . $m->year]
                + $this->outcomeTotals($trendRows->filter(fn ($r) => $r->ym === $key));
        }

        $rangeRows = $this->outcomes($period['start'], $period['end'], $city);
        $current = ['label' => $period['label'], 'full_label' => $period['label']] + $this->outcomeTotals($rangeRows);

        $prev = $this->period($period['type'], $period['prev_date']);
        $previous = ['label' => $prev['label'], 'full_label' => $prev['label']]
            + $this->outcomeTotals($this->outcomes($prev['start'], $prev['end'], $city));

        $sum = $this->outcomeTotals($trendRows);

        $byKota = [];
        foreach ($rangeRows->groupBy('kota') as $kota => $group) {
            $byKota[] = ['kota' => $kota] + $this->outcomeTotals($group);
        }

        return [
            'period' => $period,
            'months' => $list,
            'current' => $current,
            'previous' => $previous,
            'average' => ['on_time_rate' => $sum['on_time_rate'], 'done_rate' => $sum['done_rate'], 'months' => $months],
            'by_kota' => $byKota,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Ringkasan stok
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Stok menipis (kondisi saat ini) + pemakaian pada periode yang dipilih
     * + tren pemakaian 6 bulan yang berakhir di bulan periode itu.
     */
    public function stockSummary(?string $city, array $period): array
    {
        $anchor = Carbon::parse($period['start'], self::TZ)->startOfMonth();
        $trendStart = $anchor->copy()->subMonthsNoOverflow(5)->toDateString();
        $trendEnd = $anchor->copy()->endOfMonth()->toDateString();

        $counts = DB::table('stocks')->where('is_active', 1)
            ->selectRaw('COUNT(*) as total, SUM(quantity <= limit_qty) as low, SUM(quantity <= 0) as empty_stock')
            ->first();

        $lowList = DB::table('stocks')->where('is_active', 1)
            ->whereColumn('quantity', '<=', 'limit_qty')
            ->orderBy('quantity')->orderBy('name')
            ->limit(6)
            ->get(['id', 'code', 'name', 'quantity', 'unit', 'limit_qty']);

        $usage = fn () => DB::table('stock_usages as u')
            ->join('machines as m', 'm.id', '=', 'u.machine_id')
            ->when($city, fn ($q) => $q->where('m.kota', $city));

        $periodTotals = $usage()->whereBetween('u.used_at', [$period['start'], $period['end']])
            ->selectRaw('COALESCE(SUM(u.quantity_used), 0) as qty, COUNT(DISTINCT u.stock_id) as items, COUNT(*) as times')
            ->first();

        $top = $usage()->join('stocks as s', 's.id', '=', 'u.stock_id')
            ->whereBetween('u.used_at', [$period['start'], $period['end']])
            ->groupBy('u.stock_id', 's.code', 's.name', 's.unit')
            ->orderByRaw('SUM(u.quantity_used) DESC')
            ->limit(5)
            ->selectRaw('s.code, s.name, s.unit, SUM(u.quantity_used) as qty, COUNT(*) as times')
            ->get();

        $trendRows = $usage()->whereBetween('u.used_at', [$trendStart, $trendEnd])
            ->groupByRaw("DATE_FORMAT(u.used_at, '%Y-%m')")
            ->selectRaw("DATE_FORMAT(u.used_at, '%Y-%m') as ym, SUM(u.quantity_used) as qty")
            ->pluck('qty', 'ym');

        $trend = [];
        for ($i = 0; $i < 6; $i++) {
            $m = Carbon::parse($trendStart)->addMonthsNoOverflow($i);
            $trend[] = [
                'key' => $m->format('Y-m'),
                'label' => self::MONTHS_SHORT[$m->month - 1],
                'full_label' => self::MONTHS[$m->month - 1] . ' ' . $m->year,
                'qty' => (int) ($trendRows[$m->format('Y-m')] ?? 0),
            ];
        }

        return [
            'period' => $period,
            'total' => (int) $counts->total,
            'low' => (int) $counts->low,
            'empty' => (int) $counts->empty_stock,
            'healthy' => (int) $counts->total - (int) $counts->low,
            'low_items' => $lowList,
            'month_label' => $period['label'],
            'month_usage' => ['qty' => (int) $periodTotals->qty, 'items' => (int) $periodTotals->items, 'times' => (int) $periodTotals->times],
            'top_used' => $top,
            'trend' => $trend,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Aktivitas user
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Rekap aktivitas per user dalam satu periode.
     *  - laporan: maintenance_records (waktu kirim = created_at)
     *  - keputusan approval: approvals (decided_at)
     *  - login & aksi lain (tambah/edit/hapus data, dll): activity_logs
     * Angka laporan/approval diambil dari tabel aslinya, bukan dari teks log,
     * supaya tidak terpengaruh perubahan nama aktivitas atau log ringkasan bulk.
     */
    public function activity(array $period, ?string $city): array
    {
        [$from, $to] = $this->utcRange($period['start'], $period['end']);

        $users = DB::table('users as u')
            ->leftJoin('roles as ro', 'ro.name', '=', 'u.role')
            ->when($city, fn ($q) => $q->whereIn('u.city', [$city, 'both']))
            ->orderBy('u.full_name')
            ->get(['u.id', 'u.full_name', 'u.role', 'u.city', 'ro.display_name']);

        $reports = DB::table('maintenance_records')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('technician_id')
            ->selectRaw('technician_id, COUNT(*) as sent, SUM(is_unscheduled = 0) as scheduled, SUM(is_unscheduled = 0 AND is_late = 0) as on_time, SUM(is_unscheduled = 1) as unscheduled, AVG(duration_minutes) as avg_duration')
            ->get()->keyBy('technician_id');

        $actions = DB::table('maintenance_actions as a')
            ->join('maintenance_records as r', 'r.id', '=', 'a.record_id')
            ->where('r.status', 'completed')
            ->whereBetween('r.created_at', [$from, $to])
            ->groupBy('r.technician_id')
            ->selectRaw("r.technician_id, COUNT(*) as checked, SUM(a.action_type = 'replace') as replaced")
            ->get()->keyBy('technician_id');

        $decisions = DB::table('approvals as a')
            ->join('maintenance_records as r', 'r.id', '=', 'a.record_id')
            ->leftJoin('approvals as p', function ($j) {
                $j->on('p.record_id', '=', 'a.record_id')->whereRaw('p.step_order = a.step_order - 1');
            })
            ->whereIn('a.decision', ['approved', 'rejected'])
            ->whereBetween('a.decided_at', [$from, $to])
            ->groupBy('a.approver_id')
            ->selectRaw("a.approver_id, SUM(a.decision = 'approved') as approved, SUM(a.decision = 'rejected') as rejected,
                         AVG(GREATEST(TIMESTAMPDIFF(MINUTE, COALESCE(p.decided_at, r.created_at), a.decided_at), 0)) as avg_response")
            ->get()->keyBy('approver_id');

        $logs = DB::table('activity_logs')
            ->whereNotNull('user_id')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('user_id')
            ->selectRaw("user_id,
                SUM(activity = 'Login User') as logins,
                SUM(activity <> 'Login User' AND activity NOT LIKE '%Laporan%' AND activity NOT LIKE 'Peringatan%') as other_actions")
            ->get()->keyBy('user_id');

        $lastLogin = DB::table('activity_logs')
            ->where('activity', 'Login User')->whereNotNull('user_id')
            ->groupBy('user_id')
            ->selectRaw('user_id, MAX(created_at) as last_login')
            ->pluck('last_login', 'user_id');

        $rows = $users->map(function ($u) use ($reports, $actions, $decisions, $logs, $lastLogin) {
            $r = $reports[$u->id] ?? null;
            $a = $actions[$u->id] ?? null;
            $d = $decisions[$u->id] ?? null;
            $l = $logs[$u->id] ?? null;

            $sent = (int) ($r->sent ?? 0);
            $approved = (int) ($d->approved ?? 0);
            $rejected = (int) ($d->rejected ?? 0);
            $other = (int) ($l->other_actions ?? 0);
            $logins = (int) ($l->logins ?? 0);
            $last = $lastLogin[$u->id] ?? null;

            return [
                'id' => $u->id,
                'name' => $u->full_name,
                'role' => $u->role,
                'role_display' => $u->display_name ?: $u->role,
                'city' => $u->city,
                'reports_sent' => $sent,
                'scheduled' => (int) ($r->scheduled ?? 0),
                'unscheduled' => (int) ($r->unscheduled ?? 0),
                'on_time_rate' => $this->pct((int) ($r->on_time ?? 0), (int) ($r->scheduled ?? 0)),
                'avg_duration_min' => $r && $r->avg_duration !== null ? (int) round($r->avg_duration) : null,
                'components_checked' => (int) ($a->checked ?? 0),
                'components_replaced' => (int) ($a->replaced ?? 0),
                'approved' => $approved,
                'rejected' => $rejected,
                'avg_response_min' => $d && $d->avg_response !== null ? (int) round($d->avg_response) : null,
                'logins' => $logins,
                'other_actions' => $other,
                'total_actions' => $sent + $approved + $rejected + $other,
                'last_login_at' => $last ? Carbon::parse($last, 'UTC')->toIso8601String() : null,
            ];
        })->sortByDesc('total_actions')->values();

        // Pembanding: periode sebelumnya dengan panjang yang sama
        $len = Carbon::parse($period['start'])->diffInDays(Carbon::parse($period['end'])) + 1;
        $prevEnd = Carbon::parse($period['start'])->subDay()->toDateString();
        $prevStart = Carbon::parse($period['start'])->subDays($len)->toDateString();
        [$pFrom, $pTo] = $this->utcRange($prevStart, $prevEnd);
        $prevReports = DB::table('maintenance_records')->where('status', 'completed')->whereBetween('created_at', [$pFrom, $pTo])->count();
        $prevDecisions = DB::table('approvals')->whereIn('decision', ['approved', 'rejected'])->whereBetween('decided_at', [$pFrom, $pTo])->count();

        return [
            'period' => $period,
            'summary' => [
                'users' => $rows->count(),
                'active_users' => $rows->where('total_actions', '>', 0)->count() + $rows->where('total_actions', 0)->where('logins', '>', 0)->count(),
                'reports' => $rows->sum('reports_sent'),
                'decisions' => $rows->sum('approved') + $rows->sum('rejected'),
                'logins' => $rows->sum('logins'),
                'prev_reports' => $prevReports,
                'prev_decisions' => $prevDecisions,
            ],
            'daily' => $this->dailyActivity($period, $from, $to),
            'users' => $rows,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /** Laporan & keputusan per hari (tanggal WIB) untuk grafik batang kecil. */
    private function dailyActivity(array $period, string $from, string $to): array
    {
        // Offset WIB (jam, tanpa DST) disisipkan sebagai integer literal: MySQL menganggap
        // ekspresi ber-placeholder di SELECT dan GROUP BY sebagai dua ekspresi berbeda.
        $offset = (int) Carbon::now(self::TZ)->offsetHours;

        $reports = DB::table('maintenance_records')
            ->where('status', 'completed')->whereBetween('created_at', [$from, $to])
            ->groupByRaw("DATE(DATE_ADD(created_at, INTERVAL {$offset} HOUR))")
            ->selectRaw("DATE(DATE_ADD(created_at, INTERVAL {$offset} HOUR)) as d, COUNT(*) as n")
            ->pluck('n', 'd');

        $decisions = DB::table('approvals')
            ->whereIn('decision', ['approved', 'rejected'])->whereBetween('decided_at', [$from, $to])
            ->groupByRaw("DATE(DATE_ADD(decided_at, INTERVAL {$offset} HOUR))")
            ->selectRaw("DATE(DATE_ADD(decided_at, INTERVAL {$offset} HOUR)) as d, COUNT(*) as n")
            ->pluck('n', 'd');

        $days = [];
        for ($d = Carbon::parse($period['start']); $d->lte(Carbon::parse($period['end'])); $d->addDay()) {
            $key = $d->toDateString();
            $days[] = [
                'date' => $key,
                'label' => $d->day,
                'dow' => self::DAYS_SHORT[$d->dayOfWeek],
                'reports' => (int) ($reports[$key] ?? 0),
                'decisions' => (int) ($decisions[$key] ?? 0),
            ];
        }
        return $days;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Rekap (mingguan / bulanan) — fokus pada MESIN: sudah dicek penuh, sebagian, atau belum
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @param string|null $city 'sby' | 'pasuruan' | null (semua kota)
     */
    public function recap(array $period, ?string $city): array
    {
        $start = $period['start'];
        $end = $period['end'];
        $dateFrom = $start . ' 00:00:00';
        $dateTo = $end . ' 23:59:59';
        [$utcFrom, $utcTo] = $this->utcRange($start, $end);

        // ── Populasi mesin: dijadwalkan di periode ini ATAU sudah dicek di periode ini ──
        $machines = DB::table('machines')->where('status', '!=', 'inactive')
            ->when($city, fn ($q) => $q->where('kota', $city))
            ->orderBy('name')->get(['id', 'name', 'kota']);

        $componentTotals = DB::table('machine_components as c')
            ->join('machines as m', 'm.id', '=', 'c.machine_id')
            ->where('m.status', '!=', 'inactive')
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('c.machine_id')
            ->selectRaw('c.machine_id, COUNT(*) as n')
            ->pluck('n', 'machine_id');

        $scheduled = DB::table('schedule_occurrences as o')
            ->join('maintenance_schedules as s', 's.id', '=', 'o.schedule_id')
            ->join('machines as m', 'm.id', '=', 'o.machine_id')
            ->where('s.is_active', 1)->where('m.status', '!=', 'inactive')
            ->whereBetween('o.due_date', [$start, $end])
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->distinct()->pluck('o.machine_id')->flip();

        // Komponen unik yang dicek per mesin (laporan ditolak tidak dihitung)
        $checked = DB::table('maintenance_actions as a')
            ->join('maintenance_records as r', 'r.id', '=', 'a.record_id')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->where('r.status', 'completed')
            ->whereBetween('r.maintenance_date', [$dateFrom, $dateTo])
            ->whereNotExists($this->rejectedRecordFilter())
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('r.machine_id')
            ->selectRaw('r.machine_id, COUNT(DISTINCT a.machine_component_id) as n')
            ->pluck('n', 'machine_id');

        $buckets = fn () => ['total' => 0, 'complete' => 0, 'partial' => 0, 'none' => 0];
        $byKota = ['sby' => ['kota' => 'sby'] + $buckets(), 'pasuruan' => ['kota' => 'pasuruan'] + $buckets()];
        $status = $buckets();
        $partialList = [];
        $noneList = [];
        $componentsChecked = 0;

        foreach ($machines as $m) {
            $c = (int) ($checked[$m->id] ?? 0);
            if (!$scheduled->has($m->id) && $c === 0) {
                continue; // tidak dijadwalkan dan tidak dicek → tidak masuk hitungan
            }
            $t = (int) ($componentTotals[$m->id] ?? 0);
            $key = $t > 0 && $c >= $t ? 'complete' : ($c > 0 ? 'partial' : 'none');

            $componentsChecked += $c;
            $status['total']++;
            $status[$key]++;
            if (isset($byKota[$m->kota])) {
                $byKota[$m->kota]['total']++;
                $byKota[$m->kota][$key]++;
            }
            $row = ['name' => $m->name, 'kota' => $m->kota, 'checked' => $c, 'total' => $t];
            if ($key === 'partial') $partialList[] = $row;
            if ($key === 'none') $noneList[] = $row;
        }

        // ── Kepatuhan jadwal (sama dengan kartu Kepatuhan) ──
        $schedule = $this->outcomeTotals($this->outcomes($start, $end, $city));

        // ── Tahap approval laporan (per laporan, 3 tahap bila alur default) ──
        $approval = $this->approvalStatus($start, $end, $city);

        // ── Keputusan approver dalam periode (berdasarkan waktu keputusan) ──
        $approvers = DB::table('approvals as a')
            ->join('users as u', 'u.id', '=', 'a.approver_id')
            ->join('maintenance_records as r', 'r.id', '=', 'a.record_id')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->whereIn('a.decision', ['approved', 'rejected'])
            ->whereBetween('a.decided_at', [$utcFrom, $utcTo])
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('a.approver_id', 'u.full_name')
            ->orderByRaw("SUM(a.decision = 'approved') DESC")
            ->selectRaw("u.full_name as name, SUM(a.decision = 'approved') as approved, SUM(a.decision = 'rejected') as rejected")
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'approved' => (int) $r->approved, 'rejected' => (int) $r->rejected]);

        // ── Kinerja teknisi: mesin & komponen yang dicek ──
        $technicians = DB::table('maintenance_records as r')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->join('users as u', 'u.id', '=', 'r.technician_id')
            ->leftJoin('maintenance_actions as a', 'a.record_id', '=', 'r.id')
            ->where('r.status', 'completed')
            ->whereBetween('r.maintenance_date', [$dateFrom, $dateTo])
            ->whereNotExists($this->rejectedRecordFilter())
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('r.technician_id', 'u.full_name')
            ->orderByRaw('COUNT(a.id) DESC')
            ->limit(10)
            ->selectRaw('u.full_name as name, COUNT(DISTINCT r.machine_id) as machines, COUNT(a.id) as components')
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'machines' => (int) $r->machines, 'components' => (int) $r->components]);

        // ── Stok ──
        $stockUsage = DB::table('stock_usages as u')->join('machines as m', 'm.id', '=', 'u.machine_id')
            ->whereBetween('u.used_at', [$start, $end])->when($city, fn ($q) => $q->where('m.kota', $city));
        $stockTotals = (clone $stockUsage)->selectRaw('COALESCE(SUM(u.quantity_used), 0) as qty, COUNT(DISTINCT u.stock_id) as items')->first();
        $stockTop = (clone $stockUsage)->join('stocks as s', 's.id', '=', 'u.stock_id')
            ->groupBy('u.stock_id', 's.code', 's.name', 's.unit')->orderByRaw('SUM(u.quantity_used) DESC')->limit(5)
            ->selectRaw('s.code, s.name, s.unit, SUM(u.quantity_used) as qty')->get();
        $lowCount = DB::table('stocks')->where('is_active', 1)->whereColumn('quantity', '<=', 'limit_qty')->count();

        return [
            'period' => $period,
            'scope' => $city ?? 'both',
            'summary' => [
                'machines_total' => $status['total'],
                'complete' => $status['complete'],
                'partial' => $status['partial'],
                'none' => $status['none'],
                'components_checked' => $componentsChecked,
                'approved' => $approval['approved'],
                'in_progress' => $approval['in_progress'],
                'waiting' => $approval['waiting'],
                'rejected' => $approval['rejected'],
            ],
            'machine_by_kota' => array_values($byKota),
            'machines_partial' => $partialList,
            'machines_none' => $noneList,
            'approval_stages' => $approval['stages'],
            'approvers' => $approvers,
            'schedule' => $schedule,
            'technicians' => $technicians,
            'stock' => [
                'used_qty' => (int) $stockTotals->qty,
                'used_items' => (int) $stockTotals->items,
                'top' => $stockTop,
                'low_count' => $lowCount,
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Status approval laporan yang dibuat dalam periode.
     *  - ditolak: ada keputusan rejected
     *  - disetujui: semua tahap approved
     *  - sisanya: sedang diproses / menunggu, dihitung per tahap yang sedang ditunggu
     *
     * Tahap diambil dari snapshot alur saat laporan dibuat (fallback ke alur aktif).
     */
    private function approvalStatus(string $start, string $end, ?string $city): array
    {
        $out = ['approved' => 0, 'in_progress' => 0, 'waiting' => 0, 'rejected' => 0, 'stages' => []];

        $recs = DB::table('maintenance_records as r')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->join('users as u', 'u.id', '=', 'r.technician_id')
            ->where('r.status', 'completed')
            ->whereBetween('r.maintenance_date', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->get(['r.id', 'u.role as tech_role', 'r.approval_flow_snapshot']);

        if ($recs->isEmpty()) {
            return $out;
        }

        $decisions = DB::table('approvals as a')
            ->join('maintenance_records as r', 'r.id', '=', 'a.record_id')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->where('r.status', 'completed')
            ->whereBetween('r.maintenance_date', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('a.record_id')
            ->selectRaw("a.record_id, SUM(a.decision = 'approved') as ok, SUM(a.decision = 'rejected') as rej")
            ->get()->keyBy('record_id');

        $roleNames = DB::table('roles')->pluck('display_name', 'name');
        $flow = DB::table('approval_flow_steps')->where('is_active', 1)
            ->orderBy('step_order')->get(['reporter_role', 'role'])->groupBy('reporter_role');

        $stageCounts = [];
        foreach ($recs as $rec) {
            $d = $decisions[$rec->id] ?? null;
            if ($d && (int) $d->rej > 0) {
                $out['rejected']++;
                continue;
            }

            $roles = $this->stepRoles($rec->approval_flow_snapshot, $rec->tech_role, $flow);
            $done = $d ? (int) $d->ok : 0;

            if ($done >= max(count($roles), 1)) {
                $out['approved']++;
                continue;
            }
            $done > 0 ? $out['in_progress']++ : $out['waiting']++;

            $next = $roles[$done] ?? 'unknown';
            $stageCounts[$next] = ($stageCounts[$next] ?? 0) + 1;
        }

        arsort($stageCounts);
        foreach ($stageCounts as $role => $count) {
            $out['stages'][] = [
                'role' => $role,
                'label' => $roleNames[$role] ?? $role,
                'count' => $count,
            ];
        }

        return $out;
    }

    /** Urutan role approval untuk satu laporan (dari snapshot, fallback alur aktif). */
    private function stepRoles(?string $snapshotJson, string $reporterRole, $flow): array
    {
        $pick = function (array $steps) use ($reporterRole) {
            $own = array_values(array_filter($steps, fn ($s) => ($s['reporter_role'] ?? null) === $reporterRole));
            if (!$own && $reporterRole !== 'default') {
                $own = array_values(array_filter($steps, fn ($s) => ($s['reporter_role'] ?? null) === 'default'));
            }
            return array_map(fn ($s) => $s['role'], $own);
        };

        $snapshot = $snapshotJson ? json_decode($snapshotJson, true) : null;
        if (is_array($snapshot) && $snapshot) {
            $roles = $pick($snapshot);
            if ($roles) return $roles;
        }

        $rows = $flow->get($reporterRole) ?? $flow->get('default') ?? collect();
        return $rows->pluck('role')->all();
    }

    /**
     * Kepatuhan per MESIN per bulan, 6 bulan berakhir di bulan ini.
     *  - selesai : semua komponen mesin sudah dicek di bulan itu
     *  - sebagian: sebagian komponen sudah dicek
     *  - belum   : belum ada komponen yang dicek
     * Populasi = mesin yang dijadwalkan di bulan itu, ditambah mesin yang sudah dicek bulan itu.
     * Laporan yang ditolak tidak dihitung. Jumlah query konstan (4), tidak per mesin.
     */
    public function machineCompliance(?string $city, int $months = 6): array
    {
        $anchor = Carbon::now(self::TZ)->startOfMonth();
        $first = $anchor->copy()->subMonthsNoOverflow($months - 1);
        $from = $first->toDateString();
        $to = $anchor->copy()->endOfMonth()->toDateString();

        $machineKota = DB::table('machines')->where('status', '!=', 'inactive')
            ->when($city, fn ($q) => $q->where('kota', $city))
            ->pluck('kota', 'id');

        $componentTotals = DB::table('machine_components as c')
            ->join('machines as m', 'm.id', '=', 'c.machine_id')
            ->where('m.status', '!=', 'inactive')
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupBy('c.machine_id')
            ->selectRaw('c.machine_id, COUNT(*) as n')
            ->pluck('n', 'machine_id');

        // Mesin yang dijadwalkan per bulan (jadwal aktif)
        $scheduled = DB::table('schedule_occurrences as o')
            ->join('maintenance_schedules as s', 's.id', '=', 'o.schedule_id')
            ->join('machines as m', 'm.id', '=', 'o.machine_id')
            ->where('s.is_active', 1)->where('m.status', '!=', 'inactive')
            ->whereBetween('o.due_date', [$from, $to])
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupByRaw("DATE_FORMAT(o.due_date, '%Y-%m'), o.machine_id")
            ->selectRaw("DATE_FORMAT(o.due_date, '%Y-%m') as ym, o.machine_id")
            ->get();

        // Komponen unik yang dicek per mesin per bulan (laporan ditolak tidak dihitung)
        $checked = DB::table('maintenance_actions as a')
            ->join('maintenance_records as r', 'r.id', '=', 'a.record_id')
            ->join('machines as m', 'm.id', '=', 'r.machine_id')
            ->where('r.status', 'completed')
            ->whereBetween('r.maintenance_date', [$from . ' 00:00:00', $to . ' 23:59:59'])
            ->whereNotExists($this->rejectedRecordFilter())
            ->when($city, fn ($q) => $q->where('m.kota', $city))
            ->groupByRaw("DATE_FORMAT(r.maintenance_date, '%Y-%m'), r.machine_id")
            ->selectRaw("DATE_FORMAT(r.maintenance_date, '%Y-%m') as ym, r.machine_id, COUNT(DISTINCT a.machine_component_id) as n")
            ->get();

        $schedMap = [];
        foreach ($scheduled as $row) {
            $schedMap[$row->ym][$row->machine_id] = true;
        }
        $checkedMap = [];
        foreach ($checked as $row) {
            $checkedMap[$row->ym][$row->machine_id] = (int) $row->n;
        }

        $list = [];
        $sumComplete = 0;
        $sumTotal = 0;
        for ($i = 0; $i < $months; $i++) {
            $m = $first->copy()->addMonthsNoOverflow($i);
            $key = $m->format('Y-m');

            $ids = collect(array_keys($schedMap[$key] ?? []))
                ->merge(array_keys($checkedMap[$key] ?? []))
                ->unique()
                ->filter(fn ($id) => $machineKota->has($id));

            $complete = 0;
            $partial = 0;
            $none = 0;
            foreach ($ids as $id) {
                $c = $checkedMap[$key][$id] ?? 0;
                $t = (int) ($componentTotals[$id] ?? 0);
                if ($t > 0 && $c >= $t) {
                    $complete++;
                } elseif ($c > 0) {
                    $partial++;
                } else {
                    $none++;
                }
            }

            $total = $complete + $partial + $none;
            $sumComplete += $complete;
            $sumTotal += $total;

            $list[] = [
                'key' => $key,
                'label' => self::MONTHS_SHORT[$m->month - 1],
                'full_label' => self::MONTHS[$m->month - 1] . ' ' . $m->year,
                'has_schedule' => !empty($schedMap[$key]),
                'total' => $total,
                'complete' => $complete,
                'partial' => $partial,
                'none' => $none,
                'percent' => $total > 0 ? round($complete / $total * 100, 1) : null,
            ];
        }

        return [
            'months' => $list,
            'current' => end($list),
            'average' => [
                'percent' => $sumTotal > 0 ? round($sumComplete / $sumTotal * 100, 1) : null,
                'months' => $months,
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }
}
