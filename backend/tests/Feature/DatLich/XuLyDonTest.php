<?php

namespace Tests\Feature\DatLich;

use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 08 §2.2–2.3 — chấp nhận / từ chối / hủy, ẩn dữ liệu, ownership, chuỗi, tự hủy (03 §8.3, §8.6–8.9). */
class XuLyDonTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
    }

    private function taoDon(array $ghiDe = []): int
    {
        return $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload($ghiDe))->assertCreated()->json('data.booking_id');
    }

    public function test_chap_nhan_dat_han_thanh_toan_va_tu_choi_yeu_cau_trung_gio(): void
    {
        $id = $this->taoDon();
        // Phụ huynh khác gửi yêu cầu trùng giờ — PENDING được phép chồng nhau.
        $ph2 = $this->phuHuynh();
        $tre2 = $ph2->phuHuynh->treNho()->create(['ho_ten' => 'Bé Bin']);
        $id2 = $this->dangNhap($ph2)->postJson('/api/bookings', $this->payload(['tre_nho_id' => $tre2->id, 'dia_chi_cham_soc' => '45 Tây Sơn', 'phuong_thuc_thanh_toan' => 'TOAN_BO']))
            ->assertCreated()->json('data.booking_id');

        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])
            ->assertOk()
            ->assertJsonPath('data.trang_thai', 'ACCEPTED')
            ->assertJsonPath('data.tien_nguoi_giu_tre_nhan', 324000)
            ->assertJsonPath('data.can', ['caregiver-cancel']);

        $don = DonDatLich::findOrFail($id);
        $this->assertTrue($don->han_thanh_toan_coc->eq($this->vn('2026-11-17 08:00')));   // min(now + 24h, bắt đầu − 2h)
        $this->assertTrue($don->han_thanh_toan_con_lai->eq($this->vn('2026-11-18 07:00'))); // bắt đầu − 2h

        $don2 = DonDatLich::findOrFail($id2);
        $this->assertSame('REJECTED', $don2->trang_thai->value);
        $this->assertSame('Khung giờ đã được nhận cho yêu cầu khác.', $don2->ly_do_tu_choi);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $ph2->id, 'loai_thong_bao' => 'YEU_CAU_TU_DONG_TU_CHOI']);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->ph->id, 'loai_thong_bao' => 'DON_DA_NHAN']);

        $this->patchJson("/api/bookings/{$id2}/status", ['status' => 'ACCEPTED'])
            ->assertStatus(409)->assertJsonPath('message', 'Yêu cầu đặt lịch đã được xử lý trước đó.');

        // Phụ huynh thấy khoản cọc cần trả.
        $this->dangNhap($this->ph)->getJson("/api/bookings/{$id}")
            ->assertJsonPath('data.khoan_can_tra', ['loai' => 'COC', 'so_tien' => 108000, 'han' => '2026-11-17T08:00:00+07:00', 'noi_dung_chuyen_khoan' => "COC {$id}"])
            ->assertJsonPath('data.can', ['pay', 'cancel']);
    }

    public function test_chap_nhan_bi_chan_khi_het_han_qua_gio_hoac_trung_ca(): void
    {
        $id = $this->taoDon();
        $this->dangNhap($this->gtNd);

        $this->travelTo($this->vn('2026-11-17 08:01'));
        $this->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])
            ->assertStatus(409)->assertJsonPath('message', 'Yêu cầu đã hết hạn và sẽ được hệ thống tự hủy.');

        $this->travelTo($this->vn('2026-11-16 08:00'));
        $treKhac = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'X']);
        $this->donDatLich($treKhac, $this->gt, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn('2026-11-18 12:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 13:00')]);
        $this->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])
            ->assertStatus(409)->assertJsonPath('message', 'Người giữ trẻ cần ít nhất 30 phút giữa hai ca.');
    }

    public function test_tu_choi_va_huy_boi_phu_huynh(): void
    {
        $id = $this->taoDon();
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'REJECTED', 'reason' => 'Bận việc đột xuất'])
            ->assertOk()->assertJsonPath('data.ly_do_tu_choi', 'Bận việc đột xuất');
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->ph->id, 'loai_thong_bao' => 'DON_BI_TU_CHOI']);

        $id2 = $this->taoDon(['thoi_gian_bat_dau' => '2026-11-19T09:00', 'thoi_gian_ket_thuc' => '2026-11-19T11:00']);
        $this->patchJson("/api/bookings/{$id2}/cancel", ['reason' => 'Đổi kế hoạch'])
            ->assertOk()->assertJsonPath('data.phi_huy', 0);
        $don = DonDatLich::findOrFail($id2);
        $this->assertSame('CANCELLED', $don->trang_thai->value);
        $this->assertSame('PHU_HUYNH', $don->ben_huy->value);
        $this->patchJson("/api/bookings/{$id2}/cancel")->assertStatus(409);

        // Đã có tiền → chờ biểu phí hủy (đợt 3b); đang diễn ra → không tự hủy.
        $daTra = $this->donDatLich($this->tre, $this->gt, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn('2026-11-20 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-20 10:00'), 'so_tien_da_tra' => 72000]);
        $this->patchJson("/api/bookings/{$daTra->id}/cancel")->assertStatus(409)->assertJsonPath('code', 'CAN_TINH_PHI_HUY');
        $daTra->forceFill(['trang_thai' => 'IN_PROGRESS'])->save();
        $this->patchJson("/api/bookings/{$daTra->id}/cancel")->assertStatus(409)->assertJsonPath('code', 'KHONG_THE_HUY');
    }

    public function test_an_du_lieu_nhay_cam_theo_trang_thai_va_nguoi_xem(): void
    {
        $id = $this->taoDon();

        $this->dangNhap($this->gtNd)->getJson("/api/bookings/{$id}")
            ->assertJsonPath('data.phu_huynh.so_dien_thoai', null)
            ->assertJsonPath('data.tre.di_ung', null)
            ->assertJsonPath('data.tre.luu_y_dac_biet', null)
            ->assertJsonPath('data.tre.tuoi_hien_thi', '5 tuổi')
            ->assertJsonPath('data.can', ['accept', 'reject']);
        $this->getJson("/api/bookings/{$id}/family-profile")
            ->assertJsonPath('data.children.0.allergies', [])
            ->assertJsonPath('data.parent.phone', null)
            ->assertJsonPath('data.parent.mapUrl', 'https://www.google.com/maps/search/?api=1&query=12%20Tr%E1%BA%A7n%20Th%C3%A1i%20T%C3%B4ng%2C%20C%E1%BA%A7u%20Gi%E1%BA%A5y');

        $this->dangNhap($this->ph)->getJson("/api/bookings/{$id}")
            ->assertJsonPath('data.tre.di_ung', 'Đậu phộng, tôm')
            ->assertJsonPath('data.nguoi_giu_tre.so_dien_thoai', null)
            ->assertJsonMissingPath('data.phi_nen_tang')
            ->assertJsonPath('data.history.0.trang_thai_moi', 'PENDING');

        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])->assertOk();
        $this->getJson("/api/bookings/{$id}")
            ->assertJsonPath('data.phu_huynh.so_dien_thoai', '0912000001')
            ->assertJsonPath('data.tre.di_ung', 'Đậu phộng, tôm');
        $this->getJson("/api/bookings/{$id}/family-profile")
            ->assertJsonPath('data.children.0.allergies', ['Đậu phộng', 'tôm'])
            ->assertJsonPath('data.children.0.gender', 'Bé gái')
            ->assertJsonPath('data.shiftTime', '09:00 - 12:00');

        DonDatLich::whereKey($id)->update(['trang_thai' => 'CONFIRMED']);
        $this->dangNhap($this->ph)->getJson("/api/bookings/{$id}")->assertJsonPath('data.nguoi_giu_tre.so_dien_thoai', '0987000001');
    }

    public function test_truy_cap_cheo_tra_404(): void
    {
        $id = $this->taoDon();
        [$gtKhac] = $this->gtSanSang();

        $this->dangNhap($gtKhac)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])->assertNotFound();
        $this->getJson("/api/bookings/{$id}/family-profile")->assertNotFound();
        $this->getJson("/api/bookings/{$id}")->assertNotFound();

        $this->dangNhap($this->phuHuynh());
        $this->getJson("/api/bookings/{$id}")->assertNotFound();
        $this->patchJson("/api/bookings/{$id}/cancel")->assertNotFound();
        $this->getJson('/api/bookings')->assertJsonPath('meta.total', 0);

        $this->assertSame('PENDING', DonDatLich::findOrFail($id)->trang_thai->value);
    }

    public function test_danh_sach_loc_va_thong_tin_thanh_toan(): void
    {
        $this->taoDon();
        $this->taoDon(['thoi_gian_bat_dau' => '2026-11-20T09:00', 'thoi_gian_ket_thuc' => '2026-11-20T11:00']);

        $this->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('payment_account.bank_bin', '970436')
            ->assertJsonPath('so_du_vi', 0);
        $this->getJson('/api/bookings?from=2026-11-19&to=2026-11-20')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/bookings?status=ACCEPTED,CONFIRMED')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/bookings?status=XYZ')->assertUnprocessable();

        $this->dangNhap($this->gtNd)->getJson('/api/bookings')->assertJsonPath('meta.total', 2)->assertJsonMissingPath('payment_account');
    }

    public function test_chuoi_chap_nhan_kiem_tra_lai_va_han_tung_dot(): void
    {
        $sid = $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload(['lap_lai_so_tuan' => 5, 'phuong_thuc_thanh_toan' => null])))
            ->assertCreated()->json('data.series_id');
        $chuoi = LichDinhKy::findOrFail($sid);
        // Sau khi gửi, người giữ trẻ nhận ca khác trùng buổi 2 (25/11).
        $treKhac = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'X']);
        $this->donDatLich($treKhac, $this->gt, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn('2026-11-25 10:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-25 11:00')]);

        $buoi1 = $chuoi->buoi()->first();
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$buoi1->id}/status", ['status' => 'ACCEPTED'])
            ->assertStatus(409)->assertJsonPath('message', 'Vui lòng xử lý ở cấp lịch định kỳ.');

        $this->patchJson("/api/recurring-bookings/{$sid}/accept")
            ->assertOk()
            ->assertJsonPath('data.trang_thai', 'DANG_HIEU_LUC')
            ->assertJsonPath('rejected_sessions', [['ngay' => '2026-11-25', 'ly_do' => 'Trùng lịch tại thời điểm chấp nhận.']])
            ->assertJsonPath('data.dot_thanh_toan.0', fn ($d) => $d['dot'] === 1 && $d['so_buoi'] === 3 && $d['so_tien'] === 3 * 360000 && $d['han'] === '2026-11-17T08:00:00+07:00' && $d['trang_thai'] === 'CHO_THANH_TOAN')
            ->assertJsonPath('data.dot_thanh_toan.1', fn ($d) => $d['dot'] === 2 && $d['han'] === '2026-12-14T09:00:00+07:00' && $d['noi_dung_chuyen_khoan'] === "DK{$sid} D2");

        $this->assertSame(['ACCEPTED', 'REJECTED', 'ACCEPTED', 'ACCEPTED', 'ACCEPTED'], $chuoi->buoi()->get()->pluck('trang_thai.value')->all());
        $this->patchJson("/api/recurring-bookings/{$sid}/accept")->assertStatus(409);

        $this->dangNhap($this->ph)->getJson('/api/recurring-bookings')
            ->assertJsonPath('data.0.thu_text', 'Thứ 4')
            ->assertJsonPath('data.0.gio', '09:00–12:00')
            ->assertJsonPath('data.0.dot_thanh_toan_hien_tai', 1);
    }

    public function test_tu_choi_ca_chuoi(): void
    {
        $sid = $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload(['lap_lai_so_tuan' => 3, 'phuong_thuc_thanh_toan' => null])))
            ->json('data.series_id');

        $this->dangNhap($this->gtNd)->patchJson("/api/recurring-bookings/{$sid}/reject", ['reason' => 'Không phù hợp'])
            ->assertOk()->assertJsonPath('data.trang_thai', 'DA_TU_CHOI');

        $this->assertSame(3, DonDatLich::where('lich_dinh_ky_id', $sid)->where('trang_thai', 'REJECTED')->count());
        $this->dangNhap($this->phuHuynh())->getJson("/api/recurring-bookings/{$sid}")->assertNotFound();
    }

    public function test_lenh_tu_huy_het_han_phan_hoi_va_qua_han_thanh_toan(): void
    {
        $pending = $this->taoDon();
        $accepted = $this->taoDon(['thoi_gian_bat_dau' => '2026-11-20T09:00', 'thoi_gian_ket_thuc' => '2026-11-20T11:00']);
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$accepted}/status", ['status' => 'ACCEPTED'])->assertOk();

        $this->travelTo($this->vn('2026-11-17 08:05'));
        $this->artisan('bookings:expire-unpaid')->assertSuccessful();

        $p = DonDatLich::findOrFail($pending);
        $this->assertSame('CANCELLED', $p->trang_thai->value);
        $this->assertSame('Người giữ trẻ chưa phản hồi kịp.', $p->ly_do_huy);
        $this->assertDatabaseHas('lich_su_trang_thai_don', ['don_dat_lich_id' => $pending, 'trang_thai_moi' => 'CANCELLED', 'loai_tac_nhan' => 'SYSTEM']);

        $a = DonDatLich::findOrFail($accepted);
        $this->assertSame('CANCELLED', $a->trang_thai->value);
        $this->assertSame('Hệ thống tự hủy: quá hạn thanh toán.', $a->ly_do_huy);
        $this->assertSame('SYSTEM', $a->ben_huy->value);

        // Chạy lại không đổi gì (idempotent).
        $this->artisan('bookings:expire-unpaid')->expectsOutput('Hết hạn phản hồi: 0 · Quá hạn thanh toán: 0');
    }

    public function test_chuoi_qua_han_dot_2_huy_tu_dot_2_va_dung_chuoi(): void
    {
        $sid = $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload(['lap_lai_so_tuan' => 6, 'phuong_thuc_thanh_toan' => null])))
            ->json('data.series_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/recurring-bookings/{$sid}/accept")->assertOk();
        // Đợt 1 đã trả đủ (mô phỏng), đợt 2 không trả.
        DonDatLich::where('lich_dinh_ky_id', $sid)->where('dot_thanh_toan', 1)->get()
            ->each(fn ($b) => $b->forceFill(['trang_thai' => 'CONFIRMED', 'so_tien_da_tra' => $b->tong_tien, 'trang_thai_tam_giu' => 'DA_THANH_TOAN_DU'])->save());

        $this->travelTo($this->vn('2026-12-14 09:05')); // quá hạn đợt 2 (16/12 09:00 − 48h)
        $this->artisan('bookings:expire-unpaid')->assertSuccessful();

        $this->assertSame(
            ['CONFIRMED', 'CONFIRMED', 'CONFIRMED', 'CONFIRMED', 'CANCELLED', 'CANCELLED'],
            DonDatLich::where('lich_dinh_ky_id', $sid)->orderBy('so_thu_tu_buoi')->get()->pluck('trang_thai.value')->all(),
        );
        $this->assertSame('DA_DUNG', LichDinhKy::findOrFail($sid)->trang_thai->value);
    }
}
