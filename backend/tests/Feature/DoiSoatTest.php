<?php

namespace Tests\Feature;

use App\Models\KetQuaDoiSoat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** payments:reconcile lưu kết quả & báo admin khi lệch (09 §9.2, 06 §2.1 — chốt 11/11/2026). */
class DoiSoatTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    public function test_khop_luu_ket_qua_va_khong_bao_ai(): void
    {
        $finance = User::factory()->create(['role' => 'FINANCE']);

        $this->artisan('payments:reconcile')->assertSuccessful();

        $kq = KetQuaDoiSoat::ganNhat();
        $this->assertTrue($kq->khop);
        $this->assertSame(0, $kq->so_lech);
        $this->assertNull($kq->chi_tiet);
        $this->assertSame(0, $finance->notifications()->count());
    }

    public function test_lech_luu_chi_tiet_va_bao_super_admin_finance_dang_hoat_dong(): void
    {
        $superAdmin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $finance = User::factory()->create(['role' => 'FINANCE']);
        $moderator = User::factory()->create(['role' => 'MODERATOR']);
        $financeNghi = User::factory()->create(['role' => 'FINANCE', 'is_active' => false]);

        // Số dư ví không khớp sổ biến động (giả lập lỗi dữ liệu).
        $ph = $this->phuHuynh();
        $ph->forceFill(['so_du_vi' => 50000])->save();

        $this->artisan('payments:reconcile')->assertFailed();

        $kq = KetQuaDoiSoat::ganNhat();
        $this->assertFalse($kq->khop);
        $this->assertSame(1, $kq->so_lech);
        $this->assertSame(["Ví #{$ph->id}: so_du_vi 50000 ≠ sổ biến động 0"], $kq->chi_tiet);

        foreach ([$superAdmin, $finance] as $nguoiNhan) {
            $tb = $nguoiNhan->notifications()->firstOrFail();
            $this->assertSame('Đối soát tiền phát hiện 1 điểm lệch', $tb->data['title']);
            $this->assertStringContainsString("Ví #{$ph->id}", $tb->data['body']);
        }
        $this->assertSame(0, $moderator->notifications()->count());
        $this->assertSame(0, $financeNghi->notifications()->count());
    }

    public function test_giu_lich_su_va_doc_dong_moi_nhat(): void
    {
        $this->artisan('payments:reconcile');
        $this->travel(1)->day();
        $this->phuHuynh()->forceFill(['so_du_vi' => 1])->save();
        $this->artisan('payments:reconcile');

        $this->assertSame(2, KetQuaDoiSoat::count());
        $this->assertFalse(KetQuaDoiSoat::ganNhat()->khop);
    }
}
