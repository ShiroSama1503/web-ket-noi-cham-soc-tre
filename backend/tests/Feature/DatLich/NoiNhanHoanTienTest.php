<?php

namespace Tests\Feature\DatLich;

use App\Enums\NoiNhanHoanTien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** PATCH /wallet/refund-preference — phụ huynh chọn nơi nhận tiền hoàn. */
class NoiNhanHoanTienTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    private const URL = '/api/wallet/refund-preference';

    public function test_chon_hoan_ve_vi(): void
    {
        $ph = $this->phuHuynh();

        $this->dangNhap($ph)->patchJson(self::URL, ['noi_nhan_hoan_tien' => 'VI'])
            ->assertOk()
            ->assertJsonPath('data.noi_nhan_hoan_tien', 'VI');

        $this->assertSame(NoiNhanHoanTien::VI, $ph->phuHuynh->refresh()->noi_nhan_hoan_tien);
    }

    public function test_chon_ngan_hang_khi_chua_co_tai_khoan_thi_422(): void
    {
        $ph = $this->phuHuynh();

        $this->dangNhap($ph)->patchJson(self::URL, ['noi_nhan_hoan_tien' => 'NGAN_HANG'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('noi_nhan_hoan_tien');
    }

    public function test_chon_ngan_hang_khi_da_co_tai_khoan(): void
    {
        $ph = $this->phuHuynh();
        $ph->phuHuynh->forceFill(['so_tai_khoan_ma_hoa' => 'du-lieu-ma-hoa-gia'])->save();

        $this->dangNhap($ph)->patchJson(self::URL, ['noi_nhan_hoan_tien' => 'NGAN_HANG'])->assertOk();

        $this->assertSame(NoiNhanHoanTien::NGAN_HANG, $ph->phuHuynh->refresh()->noi_nhan_hoan_tien);
    }

    public function test_gia_tri_khong_hop_le_thi_422(): void
    {
        $this->dangNhap($this->phuHuynh())->patchJson(self::URL, ['noi_nhan_hoan_tien' => 'TIEN_MAT'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('noi_nhan_hoan_tien');
    }

    public function test_nguoi_giu_tre_khong_duoc_goi(): void
    {
        $this->dangNhap($this->nguoiGiuTre())->patchJson(self::URL, ['noi_nhan_hoan_tien' => 'VI'])
            ->assertForbidden();
    }
}
