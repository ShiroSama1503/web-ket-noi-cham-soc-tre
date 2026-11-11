<?php

namespace Tests\Feature\PhuHuynh;

use App\Models\TreNho;
use App\Services\TreNhoService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 04 §2.4 — hồ sơ trẻ (03 §3.4), ownership 08 §2.2. */
class TreNhoTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    public function test_tao_xem_sua_ho_so_tre(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-11 10:00', 'Asia/Ho_Chi_Minh'));
        $this->dangNhap($this->phuHuynh());

        $id = $this->postJson('/api/children', [
            'ho_ten' => 'Trần Minh Khang', 'ngay_sinh' => '2021-08-01', 'nhom_mau' => 'O', 'di_ung' => 'Đậu phộng',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Tạo hồ sơ trẻ thành công.')
            ->assertJsonPath('data.gioi_tinh', 'CHUA_RO')
            ->assertJsonPath('data.tuoi_hien_thi', '5 tuổi')
            ->json('data.id');

        $this->putJson("/api/children/{$id}", ['gioi_tinh' => 'NAM'])
            ->assertOk()
            ->assertJsonPath('message', 'Cập nhật thành công.')
            ->assertJsonPath('data.gioi_tinh', 'NAM')
            ->assertJsonPath('data.di_ung', 'Đậu phộng');

        $this->postJson('/api/children', ['ho_ten' => 'Bé út', 'ngay_sinh' => '2026-03-01'])
            ->assertJsonPath('data.tuoi_hien_thi', '8 tháng tuổi');

        $this->getJson('/api/children')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.ho_ten', 'Bé út');
    }

    public function test_validation(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/children', ['ngay_sinh' => now()->addDays(3)->toDateString(), 'gioi_tinh' => 'X'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.ho_ten.0', 'Vui lòng nhập họ tên của bé.')
            ->assertJsonPath('errors.ngay_sinh.0', 'Ngày sinh không được ở tương lai.')
            ->assertJsonValidationErrors('gioi_tinh');
    }

    public function test_truy_cap_tre_cua_phu_huynh_khac_tra_404(): void
    {
        $treNguoiKhac = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé B']);
        $this->dangNhap($this->phuHuynh());

        $this->putJson("/api/children/{$treNguoiKhac->id}", ['ho_ten' => 'Đổi tên'])->assertNotFound();
        $this->deleteJson("/api/children/{$treNguoiKhac->id}")->assertNotFound();
        $this->getJson('/api/children')->assertJsonCount(0, 'data');
        $this->assertSame('Bé B', $treNguoiKhac->fresh()->ho_ten);
    }

    public function test_xoa_mem_va_chan_khi_dang_co_don_hoat_dong(): void
    {
        $ph = $this->phuHuynh();
        $gt = $this->nguoiGiuTre()->nguoiGiuTre;
        $tre = $ph->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        $don = $this->donDatLich($tre, $gt, 'CONFIRMED');
        $this->dangNhap($ph);

        $this->deleteJson("/api/children/{$tre->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Bé đang có lịch hẹn chưa hoàn tất, không thể xóa hồ sơ.');

        $don->forceFill(['trang_thai' => 'COMPLETED'])->save();

        $this->deleteJson("/api/children/{$tre->id}")->assertOk()->assertJsonPath('message', 'Đã xóa hồ sơ trẻ thành công.');
        $this->assertSoftDeleted($tre);
        $this->getJson('/api/children')->assertJsonCount(0, 'data');

        // Đơn cũ vẫn thấy bé đã xóa mềm.
        $this->assertSame('Bé A', $don->fresh()->treNho->ho_ten);
    }

    public function test_nguoi_giu_tre_khong_goi_duoc_api_tre(): void
    {
        $this->dangNhap($this->nguoiGiuTre())->getJson('/api/children')->assertForbidden();
    }

    public function test_tuoi_hien_thi_theo_ngay_lich_viet_nam(): void
    {
        $ngaySinh = CarbonImmutable::parse('2021-11-11');

        // 00:30 ngày 11/11 giờ VN (= 17:30 UTC ngày 10/11) — đúng sinh nhật.
        $this->assertSame('5 tuổi', TreNhoService::tuoiHienThi($ngaySinh, CarbonImmutable::parse('2026-11-11 00:30', 'Asia/Ho_Chi_Minh')));
        $this->assertSame('4 tuổi', TreNhoService::tuoiHienThi($ngaySinh, CarbonImmutable::parse('2026-11-10 23:30', 'Asia/Ho_Chi_Minh')));
        $this->assertSame('Dưới 1 tháng tuổi', TreNhoService::tuoiHienThi(CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-11')));
        $this->assertNull(TreNhoService::tuoiHienThi(null));
        $this->assertInstanceOf(TreNho::class, new TreNho);
    }
}
