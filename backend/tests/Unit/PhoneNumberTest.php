<?php

namespace Tests\Unit;

use App\Services\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** 08 §1 — PhoneNumber. */
class PhoneNumberTest extends TestCase
{
    public function test_chuan_hoa_bo_khoang_trang_cham_gach_ngoac(): void
    {
        $this->assertSame('0912345678', PhoneNumber::normalize('0912 345.678'));
        $this->assertSame('0912345678', PhoneNumber::normalize('(091) 234-5678'));
        $this->assertNull(PhoneNumber::normalize('   '));
        $this->assertNull(PhoneNumber::normalize(null));
    }

    #[DataProvider('hopLe')]
    public function test_so_hop_le(string $so): void
    {
        $this->assertTrue(PhoneNumber::isValid(PhoneNumber::normalize($so)));
    }

    #[DataProvider('khongHopLe')]
    public function test_so_khong_hop_le(string $so): void
    {
        $this->assertFalse(PhoneNumber::isValid(PhoneNumber::normalize($so)));
    }

    public static function hopLe(): array
    {
        return [['0912345678'], ['+84912345678'], ['0912 345.678'], ['12345678']];
    }

    public static function khongHopLe(): array
    {
        return [['1234567'], ['09123abc78'], ['+84 91234567890123'], ['++84912345678']];
    }
}
