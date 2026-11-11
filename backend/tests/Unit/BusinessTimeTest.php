<?php

namespace Tests\Unit;

use App\Services\BusinessTime;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** 08 §1 — BusinessTime (cần config nên dùng Tests\TestCase). */
class BusinessTimeTest extends TestCase
{
    public function test_chuoi_khong_offset_duoc_hieu_la_gio_viet_nam(): void
    {
        $t = BusinessTime::parseInput('2026-11-20T08:00');

        $this->assertSame('2026-11-20T08:00:00+07:00', $t->toIso8601String());
        $this->assertSame('2026-11-20T01:00:00+00:00', BusinessTime::toDb($t)->toIso8601String());
    }

    public function test_ton_trong_offset_neu_co(): void
    {
        $this->assertSame('2026-11-20T08:00:00+07:00', BusinessTime::parseInput('2026-11-20T01:00:00Z')->toIso8601String());
        $this->assertSame('2026-11-20T08:00:00+07:00', BusinessTime::parseInput('2026-11-20T08:00:00+07:00')->toIso8601String());
        $this->assertSame('2026-11-20T09:00:00+07:00', BusinessTime::parseInput('2026-11-20T03:00:00+01:00')->toIso8601String());
    }

    public function test_thu_iso_tinh_theo_gio_viet_nam_quanh_nua_dem(): void
    {
        // 18:30 UTC Chủ Nhật 22/11/2026 = 01:30 Thứ Hai 23/11 giờ VN.
        $utc = CarbonImmutable::parse('2026-11-22T18:30:00Z');

        $this->assertSame(7, $utc->dayOfWeekIso);
        $this->assertSame(1, BusinessTime::thuTrongTuan($utc));
    }

    public function test_to_iso_tra_offset_viet_nam_va_null(): void
    {
        $this->assertSame('2026-11-20T08:00:00+07:00', BusinessTime::toIso(CarbonImmutable::parse('2026-11-20T01:00:00Z')));
        $this->assertNull(BusinessTime::toIso(null));
    }
}
