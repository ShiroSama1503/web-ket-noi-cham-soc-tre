<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/**
 * 08 §2 — các route ghi dữ liệu còn thiếu ca "dữ liệu sai": mỗi ca gửi dữ liệu không hợp lệ
 * và kiểm tra máy chủ trả 422 kèm đúng trường lỗi, không ghi gì xuống CSDL.
 * Kiểm tra dữ liệu chạy TRƯỚC khi tìm bản ghi, nên dùng id không tồn tại vẫn nhận 422.
 */
class DuLieuKhongHopLeTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    private const ID_KHONG_CO = 999999;

    // ---- Xác thực -------------------------------------------------------------

    public function test_dang_nhap_thieu_email_va_mat_khau(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'mat_khau']);
    }

    public function test_gui_lai_email_xac_nhan_va_quen_mat_khau_sai_dinh_dang_email(): void
    {
        $this->postJson('/api/auth/email/resend', ['email' => 'khong-phai-email'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'khong-phai-email'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_anh_dai_dien_khong_phai_anh(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/auth/avatar', ['avatar' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors(['avatar']);
    }

    // ---- Phụ huynh --------------------------------------------------------------

    public function test_sua_ho_so_tre_ten_rong_va_ngay_sinh_tuong_lai(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->putJson('/api/children/'.self::ID_KHONG_CO, ['ho_ten' => '', 'ngay_sinh' => '2999-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ho_ten', 'ngay_sinh']);
    }

    public function test_bao_gia_thieu_du_lieu(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/bookings/quote', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['nguoi_giu_tre_id']);
    }

    public function test_thanh_toan_don_khoan_khong_hop_le(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/bookings/'.self::ID_KHONG_CO.'/pay', ['khoan' => 'ABC', 'dung_vi' => 'co'])
            ->assertUnprocessable()->assertJsonValidationErrors(['khoan', 'dung_vi']);
    }

    public function test_thanh_toan_dot_so_dot_khong_hop_le(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/recurring-bookings/'.self::ID_KHONG_CO.'/pay', ['dot' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['dot']);
    }

    public function test_huy_lich_dinh_ky_noi_nhan_hoan_tien_khong_hop_le(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->patchJson('/api/recurring-bookings/'.self::ID_KHONG_CO.'/cancel', ['noi_nhan_hoan_tien' => 'TIEN_MAT', 'reason' => str_repeat('a', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors(['noi_nhan_hoan_tien', 'reason']);
    }

    public function test_noi_nhan_hoan_tien_mac_dinh_khong_hop_le(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->patchJson('/api/wallet/refund-preference', ['noi_nhan_hoan_tien' => 'TIEN_MAT'])
            ->assertUnprocessable()->assertJsonValidationErrors(['noi_nhan_hoan_tien']);
    }

    public function test_danh_gia_lich_dinh_ky_diem_ngoai_khoang(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/recurring-bookings/'.self::ID_KHONG_CO.'/review', ['diem_an_toan' => 6, 'diem_chuyen_mon' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['diem_an_toan', 'diem_chuyen_mon', 'diem_thai_do']);
    }

    public function test_phan_hoi_khieu_nai_thieu_noi_dung(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->postJson('/api/disputes/'.self::ID_KHONG_CO.'/response', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['noi_dung']);
    }

    // ---- Người giữ trẻ ----------------------------------------------------------

    public function test_tu_choi_lich_dinh_ky_ly_do_qua_dai(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->patchJson('/api/recurring-bookings/'.self::ID_KHONG_CO.'/reject', ['reason' => str_repeat('a', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors(['reason']);
    }

    public function test_sua_ky_nang_muc_do_va_so_nam_khong_hop_le(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->putJson('/api/caregiver/skills/'.self::ID_KHONG_CO, ['muc_do' => 'SIEU_CAP', 'kinh_nghiem_nam' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors(['muc_do', 'kinh_nghiem_nam']);
    }

    // ---- Webhook ----------------------------------------------------------------

    public function test_webhook_thieu_truong_bat_buoc(): void
    {
        config(['carenest.payment.webhook_secret' => 'test-secret']);

        $this->withHeader('X-Webhook-Secret', 'test-secret')
            ->postJson('/api/payments/webhook', ['transfer_content' => 'COC 1', 'amount' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['amount', 'bank_ref']);

        $this->assertDatabaseCount('giao_dich_thanh_toan', 0);
    }
}
