<?php

namespace Tests\Unit;

use App\Services\BalancedScheduleAllocator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class BalancedScheduleAllocatorTest extends TestCase
{
    private function workingDays(int $y, int $m): array
    {
        $out = [];
        $d = Carbon::create($y, $m, 1);
        while ($d->month === $m) {
            if (!$d->isSunday()) $out[] = $d->copy();
            $d->addDay();
        }
        return $out;
    }

    public function test_monthly_machines_are_balanced_and_gap_stays_between_3_and_5_weeks(): void
    {
        // Bulan sebelumnya: tanggal terakhir sengaja menggerombol di awal (seperti hasil logika lama yang miring).
        $prevDays = $this->workingDays(2027, 1);
        $items = [];
        for ($i = 1; $i <= 69; $i++) {
            $items[] = ['id' => "m$i", 'interval' => 28, 'prev' => $prevDays[($i * 5) % count($prevDays)]->copy(), 'order' => $i];
        }
        $days = $this->workingDays(2027, 2);

        $r = (new BalancedScheduleAllocator())->allocate($days, $items);

        $perDay = array_map(fn ($d) => $r['load'][$d->toDateString()], $days);
        $this->assertLessThanOrEqual(2, max($perDay) - min($perDay), 'beban per hari: ' . implode(',', $perDay));
        $this->assertSame(69, array_sum($perDay));

        foreach ($items as $it) {
            $due = Carbon::parse($r['dates'][$it['id']][0]);
            $gap = $it['prev']->diffInDays($due);
            $this->assertGreaterThanOrEqual(21, $gap, "{$it['id']} jarak $gap");
            $this->assertLessThanOrEqual(35 + 3, $gap, "{$it['id']} jarak $gap");
        }
    }

    public function test_two_times_a_month_keeps_second_date_after_first(): void
    {
        $items = [];
        for ($i = 1; $i <= 16; $i++) {
            $items[] = ['id' => "b$i", 'interval' => 14, 'prev' => null, 'order' => $i];
        }
        $days = $this->workingDays(2027, 2);
        $r = (new BalancedScheduleAllocator())->allocate($days, $items);

        foreach ($items as $it) {
            $dates = $r['dates'][$it['id']];
            $this->assertCount(2, $dates);
            $this->assertLessThan($dates[1], $dates[0]);
        }
        $perDay = array_map(fn ($d) => $r['load'][$d->toDateString()], $days);
        $this->assertLessThanOrEqual(1, max($perDay) - min($perDay));
    }

    public function test_existing_load_is_respected_for_a_new_machine(): void
    {
        $days = $this->workingDays(2027, 2);
        $load = [];
        foreach ($days as $i => $d) {
            $load[$d->toDateString()] = $i === 0 ? 0 : 3;
        }
        $r = (new BalancedScheduleAllocator())->allocate($days, [['id' => 'new', 'interval' => 28, 'prev' => null, 'order' => 1]], $load);
        $this->assertSame([$days[0]->toDateString()], $r['dates']['new']);
    }
}
