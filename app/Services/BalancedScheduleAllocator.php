<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Membagi jadwal maintenance satu kota untuk satu bulan agar beban tiap hari kerja rata
 * (selisih hari terpadat dan tersepi sebisa mungkin paling banyak 1), sambil menjaga
 * jarak dari tanggal sebelumnya tetap wajar.
 *
 * Aturan:
 * - Jadwal 1x sebulan (interval >= 21 hari): tanggal baru jatuh sekitar interval hari setelah
 *   tanggal terakhir, toleransi 7 hari (jadi 21 sampai 35 hari untuk interval 28).
 *   Mesin yang dulu kebagian minggu ke-4 tidak akan kebagian minggu ke-1 bulan berikutnya.
 * - Jadwal 2x sebulan (interval 10 sampai 20): dua tanggal, tanggal kedua sekitar interval
 *   hari setelah yang pertama, toleransi 3 hari.
 * - Jadwal mingguan (interval < 10): empat tanggal, toleransi 2 hari.
 * - Tanpa tanggal sebelumnya (mesin baru): bebas di bulan itu, dipilih hari paling sepi.
 *
 * Kelas ini murni hitungan (tanpa database) supaya mudah diuji.
 */
class BalancedScheduleAllocator
{
    /**
     * @param  Carbon[] $workingDays urut naik, hanya hari kerja (bukan Minggu atau libur)
     * @param  array<int, array{id: string, interval: int, prev: ?Carbon, order: int}> $items
     * @param  array<string, int> $load beban awal per tanggal (Y-m-d), mis. dari jadwal yang sudah ada
     * @return array{dates: array<string, string[]>, load: array<string, int>, relaxed: int}
     */
    public function allocate(array $workingDays, array $items, array $load = []): array
    {
        $days = array_values($workingDays);
        $dayCount = count($days);
        if ($dayCount === 0 || empty($items)) {
            return ['dates' => [], 'load' => $load, 'relaxed' => 0];
        }

        foreach ($days as $d) {
            $load[$d->toDateString()] ??= 0;
        }

        $dates = [];
        $relaxed = 0;
        $final = []; // slot terakhir tiap jadwal: tidak ada slot lain yang bergantung padanya, jadi boleh digeser lagi di akhir
        $maxSlots = 1;
        foreach ($items as $it) {
            $maxSlots = max($maxSlots, $this->slotCount((int) $it['interval']));
        }

        for ($k = 0; $k < $maxSlots; $k++) {
            $entries = [];
            foreach ($items as $it) {
                $n = $this->slotCount((int) $it['interval']);
                if ($k >= $n) {
                    continue;
                }
                $interval = max(1, (int) $it['interval']);
                $anchor = $k === 0
                    ? $it['prev']
                    : (isset($dates[$it['id']][$k - 1]) ? Carbon::parse($dates[$it['id']][$k - 1]) : null);
                $target = $anchor ? $anchor->copy()->startOfDay()->addDays($interval) : null;

                $after = $k > 0 && isset($dates[$it['id']][$k - 1]) ? $dates[$it['id']][$k - 1] : null;
                [$window, $wasRelaxed] = $this->windowFor($days, $target, $this->tolerance($interval), $k, $n, $after);
                if ($wasRelaxed) {
                    $relaxed++;
                }
                $entries[] = ['id' => $it['id'], 'order' => (int) $it['order'], 'target' => $target, 'window' => $window];
            }

            // Jendela tersempit diisi lebih dulu supaya tidak kehabisan pilihan.
            usort($entries, fn ($a, $b) => [count($a['window']), $a['order']] <=> [count($b['window']), $b['order']]);

            foreach ($entries as $i => $e) {
                $entries[$i]['day'] = $this->pickLightest($e['window'], $e['target'], $load, $e['order']);
                $load[$entries[$i]['day']]++;
            }

            $this->smooth($entries, $load);

            foreach ($entries as $e) {
                $dates[$e['id']][$k] = $e['day'];
                if ($k === $this->slotCount($this->intervalOf($items, $e['id'])) - 1) {
                    $final[] = $e;
                }
            }
        }

        // Perataan akhir lintas semua slot terakhir, karena slot yang dipilih belakangan
        // (mis. jadwal mingguan) bisa menambah beban pada hari yang sudah penuh.
        $this->smooth($final, $load);
        foreach ($final as $e) {
            $slot = $this->slotCount($this->intervalOf($items, $e['id'])) - 1;
            $dates[$e['id']][$slot] = $e['day'];
        }

        foreach ($dates as $id => $list) {
            ksort($list);
            $dates[$id] = array_values($list);
        }

        return ['dates' => $dates, 'load' => $load, 'relaxed' => $relaxed];
    }

    protected function intervalOf(array $items, string $id): int
    {
        foreach ($items as $it) {
            if ($it['id'] === $id) return (int) $it['interval'];
        }
        return 28;
    }

    public function slotCount(int $interval): int
    {
        if ($interval >= 21) return 1;
        if ($interval >= 10) return 2;
        return 4;
    }

    protected function tolerance(int $interval): int
    {
        if ($interval >= 21) return 7;
        if ($interval >= 10) return 3;
        return 2;
    }

    /**
     * @param  Carbon[] $days
     * @return array{0: string[], 1: bool} tanggal-tanggal yang boleh dipilih dan penanda apakah jendela harus dilonggarkan
     */
    protected function windowFor(array $days, ?Carbon $target, int $tol, int $k, int $n, ?string $after): array
    {
        $dayCount = count($days);
        $candidates = $days;
        if ($after !== null) {
            $candidates = array_values(array_filter($days, fn ($d) => $d->toDateString() > $after));
            if (empty($candidates)) {
                $candidates = [end($days)];
            }
        }

        if ($target === null) {
            if ($n === 1) {
                return [array_map(fn ($d) => $d->toDateString(), $candidates), false];
            }
            // Tanpa tanggal sebelumnya: slot ke-k mengambil bagian ke-k dari bulan.
            $from = intdiv($k * $dayCount, $n);
            $to = intdiv(($k + 1) * $dayCount, $n);
            $part = array_slice($days, $from, max(1, $to - $from));
            $part = array_values(array_filter($part, fn ($d) => in_array($d, $candidates, true)));
            return [array_map(fn ($d) => $d->toDateString(), $part ?: $candidates), false];
        }

        foreach ([$tol, $tol + 3] as $try => $t) {
            $win = array_values(array_filter($candidates, fn ($d) => abs($d->diffInDays($target, false)) <= $t));
            if (!empty($win)) {
                return [array_map(fn ($d) => $d->toDateString(), $win), $try > 0];
            }
        }

        // Target di luar bulan ini: ambil hari kerja yang paling dekat dengan target.
        usort($candidates, fn ($a, $b) => abs($a->diffInDays($target, false)) <=> abs($b->diffInDays($target, false)));
        return [array_map(fn ($d) => $d->toDateString(), array_slice($candidates, 0, 4)), true];
    }

    /** Hari paling sepi; bila sama, yang paling dekat dengan target; bila tidak ada target, berselang-seling menurut urutan. */
    protected function pickLightest(array $window, ?Carbon $target, array $load, int $order): string
    {
        $best = null;
        $bestKey = null;
        foreach ($window as $idx => $date) {
            $dist = $target ? abs(Carbon::parse($date)->diffInDays($target, false)) : (($idx + $order) % max(1, count($window)));
            $key = [$load[$date] ?? 0, $dist];
            if ($bestKey === null || $key < $bestKey) {
                $bestKey = $key;
                $best = $date;
            }
        }
        return $best;
    }

    /**
     * Ratakan beban: selama ada hari dengan beban lebih tinggi sedikitnya 2 dari hari lain yang bisa
     * dicapai, geser jadwal. Pergeseran boleh berantai (A pindah ke hari B, jadwal lain di hari B
     * pindah ke hari C) selama tiap jadwal tetap di dalam jendela tanggalnya sendiri.
     */
    protected function smooth(array &$entries, array &$load): void
    {
        for ($guard = 0; $guard < 500; $guard++) {
            $byDay = [];
            foreach ($entries as $i => $e) {
                $byDay[$e['day']][] = $i;
            }

            $days = array_keys($load);
            usort($days, fn ($x, $y) => $load[$y] <=> $load[$x]);

            $moved = false;
            foreach ($days as $start) {
                // Penelusuran melebar dari hari terpadat mencari hari yang bebannya sedikitnya 2 lebih ringan.
                $parent = [$start => null];
                $queue = [$start];
                $goal = null;
                while ($queue && $goal === null) {
                    $cur = array_shift($queue);
                    foreach ($byDay[$cur] ?? [] as $i) {
                        foreach ($entries[$i]['window'] as $alt) {
                            if (array_key_exists($alt, $parent)) {
                                continue;
                            }
                            $parent[$alt] = [$cur, $i];
                            if (($load[$start] ?? 0) - ($load[$alt] ?? 0) >= 2) {
                                $goal = $alt;
                                break 2;
                            }
                            $queue[] = $alt;
                        }
                    }
                }
                if ($goal === null) {
                    continue;
                }

                for ($node = $goal; $parent[$node] !== null; $node = $parent[$node][0]) {
                    [$from, $i] = $parent[$node];
                    $entries[$i]['day'] = $node;
                }
                $load[$start]--;
                $load[$goal]++;
                $moved = true;
                break;
            }

            if (!$moved) {
                return;
            }
        }
    }
}
