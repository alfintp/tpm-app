<?php

namespace App\Http\Controllers;

use App\Services\DashboardInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Endpoint ringkasan untuk Dashboard. Read-only, di-cache singkat per lingkup kota + periode,
 * dan akses dicek di backend. Semua endpoint memakai parameter filter yang sama:
 *   period = week | month   (default month)
 *   date   = Y-m-d          (tanggal mana pun di dalam periode; default hari ini)
 *   kota   = sby | pasuruan | both
 */
class DashboardInsightsController extends Controller
{
    private const CACHE_SECONDS = 90;

    public function __construct(private DashboardInsights $insights)
    {
    }

    /** Rangkuman (kepatuhan, stok, aktivitas user, rekap) hanya untuk yang punya izin dashboard.summary. */
    private function authorizeSummary(Request $request): void
    {
        abort_unless(
            $request->user()->canData('dashboard.summary'),
            403,
            'Anda tidak memiliki akses ke rangkuman dashboard.'
        );
    }

    /**
     * Kota user yang spesifik selalu mengunci cakupan. User "both" boleh memilih kota
     * lewat parameter; null berarti semua kota.
     */
    private function resolveCity(Request $request): ?string
    {
        $userCity = $request->user()->city;
        if ($userCity && $userCity !== 'both') {
            return $userCity;
        }
        $requested = $request->query('kota');
        return ($requested && $requested !== 'both') ? $requested : null;
    }

    private function resolvePeriod(Request $request): array
    {
        $validated = $request->validate([
            'period' => 'nullable|in:week,month',
            'date' => 'nullable|date_format:Y-m-d',
            'kota' => 'nullable|in:sby,pasuruan,both',
        ]);
        return $this->insights->period($validated['period'] ?? 'month', $validated['date'] ?? null);
    }

    private function cached(Request $request, string $key, callable $callback)
    {
        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }
        return Cache::remember($key, self::CACHE_SECONDS, $callback);
    }

    /** Kepatuhan jadwal per bulan untuk rentang bulan pilihan (default 6 bulan berakhir di bulan ini). */
    public function compliance(Request $request)
    {
        $this->authorizeSummary($request);
        $city = $this->resolveCity($request);

        $validated = $request->validate([
            'from' => 'nullable|date_format:Y-m',
            'to' => 'nullable|date_format:Y-m',
        ]);
        $now = now(DashboardInsights::TZ)->startOfMonth();
        $to = $validated['to'] ?? $now->format('Y-m');
        $from = $validated['from'] ?? \Carbon\Carbon::createFromFormat('Y-m-d', $to . '-01')->subMonthsNoOverflow(5)->format('Y-m');

        return response()->json($this->cached(
            $request,
            'insights:compliance-schedule:' . ($city ?? 'all') . ":{$from}:{$to}",
            fn () => $this->insights->scheduleTrend($city, $from, $to)
        ));
    }

    public function stock(Request $request)
    {
        $this->authorizeSummary($request);
        $period = $this->resolvePeriod($request);
        $city = $this->resolveCity($request);

        return response()->json($this->cached(
            $request,
            'insights:stock:' . ($city ?? 'all') . ":{$period['type']}:{$period['start']}",
            fn () => $this->insights->stockSummary($city, $period)
        ));
    }

    public function activity(Request $request)
    {
        $this->authorizeSummary($request);
        $period = $this->resolvePeriod($request);
        $city = $this->resolveCity($request);

        return response()->json($this->cached(
            $request,
            'insights:activity:' . ($city ?? 'all') . ":{$period['type']}:{$period['start']}",
            fn () => $this->insights->activity($period, $city)
        ));
    }

    public function recap(Request $request)
    {
        $this->authorizeSummary($request);
        $period = $this->resolvePeriod($request);
        $userCity = $request->user()->city;
        $city = $this->resolveCity($request);

        $data = $this->cached(
            $request,
            'insights:recap:' . ($city ?? 'all') . ":{$period['type']}:{$period['start']}",
            fn () => $this->insights->recap($period, $city)
        );
        $data['generated_by'] = $request->user()->full_name;
        $data['scope_locked'] = $userCity && $userCity !== 'both';

        return response()->json($data);
    }
}
