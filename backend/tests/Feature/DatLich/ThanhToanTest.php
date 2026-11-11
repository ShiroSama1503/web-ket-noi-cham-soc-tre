<?php

namespace Tests\Feature\DatLich;

use App\Console\Commands\DoiSoatThanhToan;
use App\Enums\LoaiBienDongVi;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\User;
use App\Services\CancellationService;
use App\Services\EscrowService;
use App\Services\PaymentService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 08 §1 + §2.3 — tiền: thanh toán, escrow, hủy & hoàn, ví, đối soát (09). */
class ThanhToanTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
        config(['carenest.payment.webhook_secret' => 'test-secret']);
    }

    /** Đơn 18/11 09:00–12:00 (360.000 đ) đã được người giữ trẻ chấp nhận. */
    private function donDaNhan(string $phuongThuc = 'COC', array $ghiDe = []): DonDatLich
    {
        $id = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload(['phuong_thuc_thanh_toan' => $phuongThuc, ...$ghiDe]))
            ->assertCreated()->json('data.booking_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])->assertOk();

        return DonDatLich::findOrFail($id);
    }

    private function webhook(string $noiDung, int $soTien, string $ref)
    {
        return $this->withHeader('X-Webhook-Secret', 'test-secret')
            ->postJson('/api/payments/webhook', ['transfer_content' => $noiDung, 'amount' => $soTien, 'bank_ref' => $ref]);
    }

    private function napVi(NguoiDung $nd, int $soTien): void
    {
        $admin = User::factory()->create(['role' => 'FINANCE']);
        DB::transaction(fn () => app(WalletService::class)->bienDong($nd->id, $soTien, LoaiBienDongVi::DIEU_CHINH_ADMIN, ['ghi_chu' => 'Nạp thử', 'admin_id' => $admin->id]));
    }

    private function doiSoatKhop(): void
    {
        $lenh = app(DoiSoatThanhToan::class);
        $this->assertSame([], [...$lenh->kiemTraDon(), ...$lenh->kiemTraVi()]);
    }

    // =========================================================================
    // Vòng đời tiền đầy đủ của 1 đơn COC
    // =========================================================================

    public function test_coc_roi_con_lai_bat_dau_ket_thuc_xac_nhan_giai_ngan(): void
    {
        $don = $this->donDaNhan('COC');
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'DAT_COC', 'trang_thai' => 'PENDING', 'so_tien' => 108000]);

        $this->webhook("CHUYEN TIEN COC {$don->id}", 108000, 'BANK-1')->assertOk()->assertJsonPath('data.ket_qua', 'AP_DUNG');
        $don->refresh();
        $this->assertSame('CONFIRMED', $don->trang_thai->value);
        $this->assertSame('DA_COC', $don->trang_thai_tam_giu->value);
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'THANH_TOAN_CON_LAI', 'trang_thai' => 'PENDING', 'so_tien' => 252000]);

        // Chưa đủ 100% → chưa được bắt đầu ca.
        $this->travelTo($this->vn('2026-11-18 08:45'));
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$don->id}/start")
            ->assertStatus(409)->assertJsonPath('message', 'Phụ huynh chưa hoàn tất thanh toán.');

        $this->webhook("cl {$don->id}", 252000, 'BANK-2')->assertJsonPath('data.ket_qua', 'AP_DUNG');
        $this->assertSame('DA_THANH_TOAN_DU', $don->fresh()->trang_thai_tam_giu->value);

        $this->patchJson("/api/bookings/{$don->id}/start")->assertOk()->assertJsonPath('data.trang_thai', 'IN_PROGRESS');
        $this->travelTo($this->vn('2026-11-18 12:00'));
        $this->patchJson("/api/bookings/{$don->id}/finish", ['tom_tat' => 'Bé ăn ngoan, ngủ trưa 1 tiếng.'])
            ->assertOk()->assertJsonPath('data.trang_thai_tam_giu', 'CHO_GIAI_NGAN');
        $this->assertSame(2, $don->nhatKy()->count());

        $this->dangNhap($this->ph)->getJson("/api/bookings/{$don->id}")
            ->assertJsonPath('data.han_khieu_nai', '2026-11-19T12:00:00+07:00')
            ->assertJsonPath('data.can', ['confirm-completion', 'dispute']);
        $this->patchJson("/api/bookings/{$don->id}/confirm-completion")->assertOk()->assertJsonPath('data.trang_thai', 'COMPLETED');

        $don->refresh();
        $this->assertSame('DA_GIAI_NGAN', $don->trang_thai_tam_giu->value);
        $this->assertSame(324000, $this->gtNd->fresh()->so_du_vi);
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'GIAI_NGAN', 'so_tien' => 324000]);
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'PHI_NEN_TANG', 'so_tien' => 36000]);

        // Giải ngân 2 lần không cộng 2 lần.
        DB::transaction(fn () => $this->assertFalse(app(EscrowService::class)->giaiNgan($don->fresh(['phuHuynh', 'nguoiGiuTre']))));
        $this->assertSame(324000, $this->gtNd->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    public function test_tu_hoan_tat_sau_24_gio_khieu_nai(): void
    {
        $don = $this->donDaNhan('TOAN_BO');
        $this->webhook("TT {$don->id}", 360000, 'BANK-1');
        $this->travelTo($this->vn('2026-11-18 09:00'));
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$don->id}/start")->assertOk();
        $this->travelTo($this->vn('2026-11-18 12:00'));
        $this->patchJson("/api/bookings/{$don->id}/finish")->assertOk();

        $this->travelTo($this->vn('2026-11-19 11:59'));
        $this->artisan('bookings:auto-complete')->expectsOutput('Đã tự hoàn tất: 0');
        $this->travelTo($this->vn('2026-11-19 12:01'));
        $this->artisan('bookings:auto-complete')->expectsOutput('Đã tự hoàn tất: 1');

        $this->assertSame('COMPLETED', $don->fresh()->trang_thai->value);
        $this->assertSame(324000, $this->gtNd->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    // =========================================================================
    // PaymentService — chuyển khoản đúng / dư / thiếu / không khớp, trả bằng ví
    // =========================================================================

    public function test_chuyen_du_vao_vi_chuyen_thieu_toan_bo_vao_vi_va_khong_khop(): void
    {
        $don = $this->donDaNhan('TOAN_BO');

        $this->webhook("TT {$don->id}", 100000, 'B-THIEU')->assertJsonPath('data.ket_qua', 'VAO_VI_THIEU');
        $this->assertSame(100000, $this->ph->fresh()->so_du_vi);
        $this->assertSame('ACCEPTED', $don->fresh()->trang_thai->value);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->ph->id, 'tieu_de' => 'Chuyển khoản chưa đủ']);

        $this->webhook("TT {$don->id}", 400000, 'B-DU')->assertJsonPath('data.ket_qua', 'AP_DUNG');
        $this->assertSame('CONFIRMED', $don->fresh()->trang_thai->value);
        $this->assertSame(140000, $this->ph->fresh()->so_du_vi); // 100.000 + 40.000 dư

        // Webhook gửi lại cùng mã → bỏ qua.
        $this->webhook("TT {$don->id}", 400000, 'B-DU')->assertJsonPath('data.ket_qua', 'DA_XU_LY_TRUOC');
        $this->assertSame(140000, $this->ph->fresh()->so_du_vi);

        // Đơn đã đủ tiền / nội dung lạ.
        $this->webhook("TT {$don->id}", 50000, 'B-KHONG-KHOP')->assertJsonPath('data.ket_qua', 'VAO_VI_KHONG_KHOP');
        $this->webhook('ung ho quy', 70000, 'B-LA')->assertJsonPath('data.ket_qua', 'CHUA_XAC_DINH');
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['ma_doi_soat_ngan_hang' => 'B-LA', 'trang_thai' => 'CHUA_XAC_DINH', 'loai_giao_dich' => 'NAP_VI']);
        $this->assertSame(190000, $this->ph->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    public function test_webhook_sai_bi_mat_tra_401(): void
    {
        $this->withHeader('X-Webhook-Secret', 'sai')->postJson('/api/payments/webhook', ['transfer_content' => 'COC 1', 'amount' => 1, 'bank_ref' => 'x'])
            ->assertUnauthorized();
        $this->postJson('/api/payments/webhook', ['transfer_content' => 'COC 1', 'amount' => 1, 'bank_ref' => 'x'])->assertUnauthorized();
    }

    public function test_tra_bang_vi_mot_phan_roi_qr_phan_con_lai(): void
    {
        $don = $this->donDaNhan('COC');
        $this->napVi($this->ph, 50000);

        $this->dangNhap($this->ph)->postJson("/api/bookings/{$don->id}/pay", ['khoan' => 'COC', 'dung_vi' => true])
            ->assertOk()
            ->assertJsonPath('data.da_tru_vi', 50000)
            ->assertJsonPath('data.con_phai_chuyen', 58000)
            ->assertJsonPath('data.noi_dung_chuyen_khoan', "COC {$don->id}")
            ->assertJsonPath('data.vietqr_url', fn ($u) => str_contains($u, 'amount=58000') && str_starts_with($u, 'https://img.vietqr.io/image/970436-'))
            ->assertJsonPath('data.booking.khoan_can_tra.so_tien', 58000);
        $this->assertSame(0, $this->ph->fresh()->so_du_vi);
        $this->assertSame('ACCEPTED', $don->fresh()->trang_thai->value);

        $this->webhook("COC {$don->id}", 58000, 'B1')->assertJsonPath('data.ket_qua', 'AP_DUNG');
        $this->assertSame('CONFIRMED', $don->fresh()->trang_thai->value);

        // Khoản không đúng → 409.
        $this->postJson("/api/bookings/{$don->id}/pay", ['khoan' => 'COC'])->assertStatus(409);
        $this->napVi($this->ph, 500000);
        $this->postJson("/api/bookings/{$don->id}/pay", ['khoan' => 'CON_LAI', 'dung_vi' => true])
            ->assertOk()->assertJsonPath('data.con_phai_chuyen', 0)->assertJsonPath('data.vietqr_url', null);
        $this->assertSame('DA_THANH_TOAN_DU', $don->fresh()->trang_thai_tam_giu->value);
        $this->assertSame(248000, $this->ph->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    // =========================================================================
    // CancellationService — biểu phí, chia phí, hoàn tiền
    // =========================================================================

    public function test_bac_phi_theo_gio_con_lai(): void
    {
        $huy = app(CancellationService::class);
        $don = $this->donDaNhan('TOAN_BO');
        $don->forceFill(['so_tien_da_tra' => 360000])->save();

        $this->assertSame(['B', 0], array_values(array_intersect_key($huy->tinhPhi($don, $this->vn('2026-11-17 08:00')), ['bac' => 1, 'phi_huy' => 1])));
        $this->assertSame(['C', 54000], array_values(array_intersect_key($huy->tinhPhi($don, $this->vn('2026-11-17 09:01')), ['bac' => 1, 'phi_huy' => 1])));
        $this->assertSame(['D', 108000], array_values(array_intersect_key($huy->tinhPhi($don, $this->vn('2026-11-18 05:01')), ['bac' => 1, 'phi_huy' => 1])));

        // Đã cọc 30% mà hủy bậc D → mất đúng tiền cọc, không hơn.
        $don->forceFill(['so_tien_da_tra' => 50000])->save();
        $this->assertSame(50000, $huy->tinhPhi($don, $this->vn('2026-11-18 08:00'))['phi_huy']);
    }

    public function test_vi_du_09_phu_huynh_huy_truoc_6_gio(): void
    {
        $don = $this->donDaNhan('TOAN_BO');
        $this->webhook("TT {$don->id}", 360000, 'B1');
        $this->travelTo($this->vn('2026-11-18 03:00'));

        $this->dangNhap($this->ph)->getJson("/api/bookings/{$don->id}/cancel-preview")
            ->assertJsonPath('data.bac', 'C')
            ->assertJsonPath('data.phi_huy', 54000)
            ->assertJsonPath('data.so_tien_hoan', 306000)
            ->assertJsonPath('data.giai_thich', 'Bạn hủy trước giờ bắt đầu 6 giờ. Phí hủy 54.000 đ (15%) được chuyển cho người giữ trẻ để bù thời gian. Bạn được hoàn 306.000 đ vào ví CareNest.');

        $this->patchJson("/api/bookings/{$don->id}/cancel", ['reason' => 'Bé ốm'])
            ->assertOk()->assertJsonPath('data', ['phi_huy' => 54000, 'so_tien_hoan' => 306000, 'noi_nhan_hoan_tien' => 'VI']);

        $this->assertSame(306000, $this->ph->fresh()->so_du_vi);
        $this->assertSame(48600, $this->gtNd->fresh()->so_du_vi);
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'PHI_NEN_TANG', 'so_tien' => 5400]);
        $this->assertSame('DA_XU_LY_HUY', $don->fresh()->trang_thai_tam_giu->value);
        $this->doiSoatKhop();
    }

    public function test_hoan_ve_ngan_hang_tao_lenh_cho_finance(): void
    {
        $don = $this->donDaNhan('TOAN_BO');
        $this->webhook("TT {$don->id}", 360000, 'B1');
        $this->dangNhap($this->ph);

        $this->patchJson("/api/bookings/{$don->id}/cancel", ['noi_nhan_hoan_tien' => 'NGAN_HANG'])
            ->assertUnprocessable()->assertJsonValidationErrors('noi_nhan_hoan_tien');

        $this->patchJson('/api/wallet/bank-account', ['ten_ngan_hang' => 'Vietcombank', 'chu_tai_khoan' => 'Nguyen Thi An', 'so_tai_khoan' => '0123 456 789'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->patchJson("/api/bookings/{$don->id}/cancel", ['noi_nhan_hoan_tien' => 'NGAN_HANG'])->assertOk()->assertJsonPath('data.so_tien_hoan', 360000);

        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'HOAN_TIEN', 'nha_cung_cap' => 'BANK_TRANSFER', 'trang_thai' => 'PENDING', 'so_tien' => 360000]);
        $this->assertSame(0, $this->ph->fresh()->so_du_vi);
        $this->getJson('/api/wallet')->assertJsonPath('data.bank.so_tai_khoan_masked', '•••• 6789')->assertJsonMissingPath('data.bank.so_tai_khoan');
        $this->doiSoatKhop();
    }

    public function test_nguoi_giu_tre_huy_hoan_100_phan_tram_va_ghi_vi_pham(): void
    {
        $don = $this->donDaNhan('COC');
        $this->webhook("COC {$don->id}", 108000, 'B1');
        $this->travelTo($this->vn('2026-11-17 20:00'));

        $this->dangNhap($this->gtNd)->getJson("/api/bookings/{$don->id}/cancel-preview")
            ->assertJsonPath('data.so_tien_hoan', 108000)->assertJsonPath('data.canh_bao_vi_pham', true);
        $this->patchJson("/api/bookings/{$don->id}/caregiver-cancel")->assertUnprocessable();
        $this->patchJson("/api/bookings/{$don->id}/caregiver-cancel", ['reason' => 'Ốm đột xuất'])->assertOk();

        $this->assertSame(108000, $this->ph->fresh()->so_du_vi);
        $this->assertSame(0, $this->gtNd->fresh()->so_du_vi);
        $this->assertDatabaseHas('lich_su_trang_thai_don', ['don_dat_lich_id' => $don->id, 'trang_thai_moi' => 'CANCELLED', 'ly_do' => 'Ốm đột xuất [VI_PHAM_HUY_DUOI_24H]']);
        $this->assertSame('Ốm đột xuất', $don->fresh()->ly_do_huy);
        $this->doiSoatKhop();
    }

    public function test_qua_han_con_lai_huy_bac_d_va_qua_han_coc_hoan_phan_tra_bang_vi(): void
    {
        $coc = $this->donDaNhan('COC');
        $this->webhook("COC {$coc->id}", 108000, 'B1');
        $chuaTra = $this->donDaNhan('COC', ['thoi_gian_bat_dau' => '2026-11-18T14:00', 'thoi_gian_ket_thuc' => '2026-11-18T16:00']);
        $this->napVi($this->ph, 30000);
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$chuaTra->id}/pay", ['khoan' => 'COC', 'dung_vi' => true])->assertJsonPath('data.da_tru_vi', 30000);

        $this->travelTo($this->vn('2026-11-18 07:05')); // quá hạn CL (09:00 − 2h) và quá hạn cọc (17/11 08:00)
        $this->artisan('bookings:expire-unpaid')->expectsOutput('Hết hạn phản hồi: 0 · Quá hạn thanh toán: 1 · Quá hạn phần còn lại: 1');

        $coc->refresh();
        $this->assertSame('CANCELLED', $coc->trang_thai->value);
        $this->assertSame(108000, $coc->phi_huy); // bậc D 30% = toàn bộ cọc
        $this->assertSame(CancellationService::LY_DO_QUA_HAN_CON_LAI, $coc->ly_do_huy);
        $chuaTra->refresh();
        $this->assertSame(0, $chuaTra->phi_huy);
        $this->assertSame(30000, $chuaTra->so_tien_hoan);
        $this->assertSame(30000, $this->ph->fresh()->so_du_vi);
        $this->assertSame(108000 - (int) round(108000 * 0.1), $this->gtNd->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    // =========================================================================
    // Lịch định kỳ: thanh toán theo đợt, chia về từng buổi
    // =========================================================================

    public function test_chuoi_tra_dot_1_bang_vi_dot_2_tao_khi_con_7_ngay(): void
    {
        $sid = $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload(['lap_lai_so_tuan' => 6, 'phuong_thuc_thanh_toan' => null])))->json('data.series_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/recurring-bookings/{$sid}/accept")->assertOk();
        $this->assertDatabaseHas('giao_dich_thanh_toan', ['lich_dinh_ky_id' => $sid, 'dot_thanh_toan' => 1, 'don_dat_lich_id' => null, 'trang_thai' => 'PENDING', 'so_tien' => 4 * 360000]);
        $this->assertDatabaseMissing('giao_dich_thanh_toan', ['lich_dinh_ky_id' => $sid, 'dot_thanh_toan' => 2]);

        $this->napVi($this->ph, 2000000);
        $this->dangNhap($this->ph)->postJson("/api/recurring-bookings/{$sid}/pay", ['dot' => 1, 'dung_vi' => true])
            ->assertOk()->assertJsonPath('data.con_phai_chuyen', 0)
            ->assertJsonPath('data.series.dot_thanh_toan.0.trang_thai', 'DA_THANH_TOAN');
        $this->assertSame([4, 2], [
            DonDatLich::where('lich_dinh_ky_id', $sid)->where('trang_thai', 'CONFIRMED')->where('trang_thai_tam_giu', 'DA_THANH_TOAN_DU')->count(),
            DonDatLich::where('lich_dinh_ky_id', $sid)->where('trang_thai', 'ACCEPTED')->count(),
        ]);

        // Đợt 2 bắt đầu 16/12 → yêu cầu tạo khi còn ≤ 7 ngày.
        $this->travelTo($this->vn('2026-12-08 08:00'));
        $this->artisan('bookings:series-next-payment')->expectsOutput('Đã tạo yêu cầu thanh toán: 0');
        $this->travelTo($this->vn('2026-12-09 10:00'));
        $this->artisan('bookings:series-next-payment')->expectsOutput('Đã tạo yêu cầu thanh toán: 1');
        $this->artisan('bookings:series-next-payment')->expectsOutput('Đã tạo yêu cầu thanh toán: 0');

        $this->webhook("DK{$sid} D2", 2 * 360000, 'B-D2')->assertJsonPath('data.ket_qua', 'AP_DUNG');
        $this->assertSame(6, DonDatLich::where('lich_dinh_ky_id', $sid)->where('trang_thai_tam_giu', 'DA_THANH_TOAN_DU')->count());
        $this->doiSoatKhop();
    }

    public function test_huy_cac_buoi_con_lai_cua_chuoi(): void
    {
        $sid = $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload(['lap_lai_so_tuan' => 3, 'phuong_thuc_thanh_toan' => null])))->json('data.series_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/recurring-bookings/{$sid}/accept")->assertOk();
        $this->webhook("DK{$sid} D1", 3 * 360000, 'B1')->assertJsonPath('data.ket_qua', 'AP_DUNG');
        $this->travelTo($this->vn('2026-11-17 15:00')); // buổi 1 còn 18h (bậc C), buổi 2–3 ≥ 24h

        $this->dangNhap($this->ph)->getJson("/api/recurring-bookings/{$sid}/cancel-preview")
            ->assertJsonPath('data.tong_phi', 54000)->assertJsonPath('data.tong_hoan', 3 * 360000 - 54000);
        $this->assertSame('DANG_HIEU_LUC', LichDinhKy::findOrFail($sid)->trang_thai->value);

        $this->patchJson("/api/recurring-bookings/{$sid}/cancel")->assertOk()->assertJsonCount(3, 'data.sessions');
        $this->assertSame('DA_HUY', LichDinhKy::findOrFail($sid)->trang_thai->value);
        $this->assertSame(3 * 360000 - 54000, $this->ph->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    // =========================================================================
    // WalletService
    // =========================================================================

    public function test_vi_so_du_sau_khong_am_va_rut_tien(): void
    {
        $this->napVi($this->gtNd, 100000);
        $this->dangNhap($this->gtNd);

        $this->postJson('/api/wallet/withdraw', ['amount' => 50000])->assertUnprocessable()
            ->assertJsonPath('errors.amount.0', 'Vui lòng cập nhật tài khoản ngân hàng trước khi rút tiền.');
        $this->patchJson('/api/wallet/bank-account', ['ten_ngan_hang' => 'MB', 'chu_tai_khoan' => 'Pham Thu Ha', 'so_tai_khoan' => '999888777'])->assertOk();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/wallet/withdraw', ['amount' => 5000])->assertUnprocessable()->assertJsonPath('errors.amount.0', 'Số tiền rút tối thiểu là 10.000đ.');
        $this->postJson('/api/wallet/withdraw', ['amount' => 100001])->assertUnprocessable()->assertJsonPath('errors.amount.0', 'Số tiền rút vượt quá số dư khả dụng.');
        $id = $this->postJson('/api/wallet/withdraw', ['amount' => 60000])->assertStatus(202)->json('data.id');

        $this->app['auth']->forgetGuards(); // request mới: đọc lại số dư từ DB
        $this->getJson('/api/wallet')->assertJsonPath('data.so_du_vi', 40000)->assertJsonPath('data.cho_rut', 60000);
        $this->getJson('/api/wallet/transactions')->assertJsonPath('data.0.so_tien', -60000)->assertJsonPath('data.0.so_du_sau', 40000);

        app(WalletService::class)->rutTienThatBai(GiaoDichThanhToan::findOrFail($id), 'Sai số tài khoản');
        $this->assertSame(100000, $this->gtNd->fresh()->so_du_vi);
        $this->expectException(LoiNghiepVu::class);
        app(WalletService::class)->xacNhanRutTien(GiaoDichThanhToan::findOrFail($id), 'X');
    }

    public function test_vi_khong_bao_gio_am(): void
    {
        $this->expectException(LoiNghiepVu::class);
        DB::transaction(fn () => app(WalletService::class)->bienDong($this->ph->id, -1, LoaiBienDongVi::THANH_TOAN_DON));
    }

    public function test_yeu_cau_dang_cho_bi_huy_khi_don_huy(): void
    {
        $don = $this->donDaNhan('COC');
        $this->dangNhap($this->ph)->patchJson("/api/bookings/{$don->id}/cancel")->assertOk()->assertJsonPath('data.phi_huy', 0);

        $this->assertDatabaseHas('giao_dich_thanh_toan', ['don_dat_lich_id' => $don->id, 'loai_giao_dich' => 'DAT_COC', 'trang_thai' => 'CANCELLED']);
        $this->webhook("COC {$don->id}", 108000, 'B-MUON')->assertJsonPath('data.ket_qua', 'VAO_VI_KHONG_KHOP');
        $this->assertSame(108000, $this->ph->fresh()->so_du_vi);
        $this->assertSame(PaymentService::class, get_class(app(PaymentService::class)));
        $this->doiSoatKhop();
    }
}
