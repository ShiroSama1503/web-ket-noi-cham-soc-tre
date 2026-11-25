<?php

namespace Tests\Feature\DatLich;

use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 08 §2.3 — tạo đơn & báo giá (03 §8.2–8.5). */
class TaoDonTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
    }

    public function test_tao_don_le_pending_co_lich_su_chua_co_giao_dich(): void
    {
        $id = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload(['ghi_chu_yeu_cau' => 'Bé uống sữa lúc 9h']))
            ->assertCreated()
            ->assertJsonPath('message', 'Đã gửi yêu cầu. Bạn sẽ được thông báo để thanh toán khi người giữ trẻ chấp nhận.')
            ->assertJsonPath('data.series_id', null)
            ->assertJsonPath('data.payment', null)
            ->assertJsonPath('data.phuong_thuc_thanh_toan', 'COC')
            ->json('data.booking_id');

        $don = DonDatLich::findOrFail($id);
        $this->assertSame('PENDING', $don->trang_thai->value);
        $this->assertSame(360000, $don->tong_tien);
        $this->assertSame(108000, $don->tien_coc);
        $this->assertSame(36000, $don->phi_nen_tang);
        $this->assertSame('Trông trẻ theo giờ', $don->ten_goi_dich_vu_snapshot);
        $this->assertSame('12 Trần Thái Tông, Cầu Giấy', $don->dia_chi_cham_soc);
        // min(tạo + 24 giờ, bắt đầu − 2 giờ) = 17/11 08:00
        $this->assertTrue($don->han_phan_hoi->eq($this->vn('2026-11-17 08:00')));
        $this->assertSame(1, $don->lichSuTrangThai()->count());
        $this->assertSame(0, $don->giaoDich()->count());
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->gtNd->id, 'loai_thong_bao' => 'DON_MOI']);

        // Đổi giá sau đó không ảnh hưởng đơn đã tạo (snapshot).
        $this->goi->update(['don_gia' => 200000]);
        $this->assertSame(120000, $don->fresh()->don_gia_snapshot);
    }

    /** Mỗi kiểm tra của 03 §8.2 một trường hợp: [ghi đè payload, chuẩn bị, HTTP, message]. */
    public function test_cac_buoc_kiem_tra_khi_tao_don(): void
    {
        $this->dangNhap($this->ph);
        $treKhac = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé khác']);
        [, $gtChuaDuyet] = $this->gtSanSang();
        $gtChuaDuyet->forceFill(['trang_thai_kyc' => 'PENDING'])->save();

        $truongHop = [
            '#1 thiếu phương thức' => [['phuong_thuc_thanh_toan' => null], null, 422, 'Dữ liệu gửi lên chưa hợp lệ. Vui lòng kiểm tra lại.'],
            '#2 kết thúc trước bắt đầu' => [['thoi_gian_ket_thuc' => '2026-11-18T08:00'], null, 422, 'Thời gian kết thúc phải sau thời gian bắt đầu.'],
            '#2 khác ngày' => [['thoi_gian_ket_thuc' => '2026-11-19T01:00'], null, 422, 'Ca làm phải bắt đầu và kết thúc trong cùng một ngày.'],
            '#2 bước 30 phút' => [['thoi_gian_bat_dau' => '2026-11-18T09:15'], null, 422, 'Giờ đặt lịch phải theo bước 30 phút (VD 08:00, 08:30).'],
            '#2 tối thiểu 1 giờ' => [['thoi_gian_ket_thuc' => '2026-11-18T09:30'], null, 422, 'Ca làm tối thiểu 1 giờ.'],
            '#3 chưa xác minh' => [['nguoi_giu_tre_id' => $gtChuaDuyet->id], null, 404, 'Người giữ trẻ chưa sẵn sàng nhận đặt lịch.'],
            '#4 tạm ngưng' => [[], fn () => $this->gt->forceFill(['trang_thai_nhan_viec' => 'TAM_NGUNG', 'tam_ngung_den' => '2026-11-30'])->save(), 422, 'Người giữ trẻ đang tạm ngưng nhận việc đến 30/11/2026.'],
            '#5 đặt trước tối thiểu' => [['thoi_gian_bat_dau' => '2026-11-16T10:00', 'thoi_gian_ket_thuc' => '2026-11-16T12:00'], null, 422, 'Cần đặt trước ít nhất 3 giờ.'],
            '#5 tối đa 8 tuần' => [['thoi_gian_bat_dau' => '2027-01-20T09:00', 'thoi_gian_ket_thuc' => '2027-01-20T12:00'], null, 422, 'Người giữ trẻ chỉ nhận đặt trước tối đa 8 tuần.'],
            '#6 thiếu địa chỉ' => [['dia_chi_cham_soc' => '   '], fn () => $this->ph->phuHuynh->forceFill(['dia_chi_chi_tiet' => null])->save(), 422, 'Vui lòng nhập địa chỉ chăm sóc trẻ.'],
            '#7 bé của người khác' => [['tre_nho_id' => $treKhac->id], null, 404, 'Không tìm thấy hồ sơ trẻ thuộc tài khoản.'],
            '#8 gói ngừng' => [[], fn () => $this->goi->forceFill(['dang_hoat_dong' => false])->save(), 422, 'Gói dịch vụ không hợp lệ hoặc đã ngừng hoạt động.'],
            '#8 gói của người giữ trẻ khác' => [['bang_gia_dich_vu_id' => $this->goiGia($gtChuaDuyet)->id], null, 422, 'Gói dịch vụ không hợp lệ hoặc đã ngừng hoạt động.'],
            '#9 ngoài giờ làm' => [['thoi_gian_bat_dau' => '2026-11-18T21:00', 'thoi_gian_ket_thuc' => '2026-11-18T23:00'], null, 422, 'Khung giờ này nằm ngoài thời gian làm việc của người giữ trẻ.'],
            '#10 trùng lịch nghỉ' => [[], fn () => $this->gt->lichNghi()->create(['thoi_gian_bat_dau' => $this->vn('2026-11-18 11:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 13:00')]), 409, 'Khung giờ này đang nằm trong lịch nghỉ của người giữ trẻ.'],
            '#11 trùng ca đã nhận' => [[], fn () => $this->donDatLich($treKhac, $this->gt, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn('2026-11-18 11:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 13:00')]), 409, 'Khung giờ này đã có ca được xác nhận.'],
            '#11 nghỉ giữa ca' => [[], fn () => $this->donDatLich($treKhac, $this->gt, 'ACCEPTED', ['thoi_gian_bat_dau' => $this->vn('2026-11-18 12:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 14:00')]), 409, 'Người giữ trẻ cần ít nhất 30 phút giữa hai ca.'],
            '#12 bé trùng lịch khác' => [[], function () {
                [, $gt2] = $this->gtSanSang();
                $this->donDatLich($this->tre, $gt2, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn('2026-11-18 10:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 11:00')]);
            }, 409, 'Bé đã có lịch hẹn khác trong khung giờ này.'],
            '#13 đã gửi yêu cầu' => [[], fn () => $this->postJson('/api/bookings', $this->payload())->assertCreated(), 409, 'Bạn đã gửi yêu cầu cho khung giờ này.'],
        ];

        foreach ($truongHop as $ten => [$ghiDe, $chuanBi, $ma, $thongBao]) {
            DB::beginTransaction(); // savepoint: cô lập từng trường hợp
            $chuanBi && $chuanBi();
            $this->app['auth']->forgetGuards(); // như request mới: đọc lại user & hồ sơ từ DB

            $res = $this->postJson('/api/bookings', array_filter($this->payload($ghiDe), fn ($v) => $v !== null));
            $this->assertSame($ma, $res->status(), "{$ten}: ".$res->getContent());
            $this->assertSame($thongBao, $res->json('message'), $ten);

            DB::rollBack();
            $this->gt->refresh();
            $this->goi->refresh();
            $this->ph->phuHuynh->refresh();
        }
    }

    public function test_ket_thuc_luc_24h_hop_le(): void
    {
        $this->gt->lichLamViec()->update(['gio_ket_thuc' => '24:00']);

        $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload([
            'thoi_gian_bat_dau' => '2026-11-18T22:00', 'thoi_gian_ket_thuc' => '2026-11-19T00:00',
        ]))->assertCreated();
    }

    public function test_bao_gia_don_le_khong_tao_don(): void
    {
        $this->dangNhap($this->ph)->postJson('/api/bookings/quote', $this->payload())
            ->assertOk()
            ->assertJsonPath('data.tong_tien', 360000)
            ->assertJsonPath('data.tien_coc', 108000)
            ->assertJsonPath('data.con_lai', 252000)
            ->assertJsonPath('data.buoi.0.ngay', '2026-11-18')
            ->assertJsonPath('data.skipped', [])
            ->assertJsonPath('data.chinh_sach_huy.1.phi_phan_tram', 15)
            ->assertJsonMissingPath('data.dot_thanh_toan');

        $this->assertSame(0, DonDatLich::count());
    }

    public function test_dinh_ky_bo_qua_buoi_khong_kha_dung_va_chia_dot(): void
    {
        // Thứ Tư 02/12 nghỉ cả ngày → buổi 3 bị bỏ qua.
        $this->gt->lichNghi()->create(['thoi_gian_bat_dau' => $this->vn('2026-12-02 00:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-12-03 00:00'), 'ca_ngay' => true]);
        $payload = $this->payload(['lap_lai_so_tuan' => 6, 'phuong_thuc_thanh_toan' => null]);
        $this->dangNhap($this->ph);

        $this->postJson('/api/bookings/quote', array_filter($payload))
            ->assertOk()
            ->assertJsonPath('data.phuong_thuc_thanh_toan', 'TOAN_BO')
            ->assertJsonCount(5, 'data.buoi')
            ->assertJsonPath('data.skipped', [['ngay' => '2026-12-02', 'ly_do' => 'Khung giờ này đang nằm trong lịch nghỉ của người giữ trẻ.']])
            ->assertJsonPath('data.tong_chuoi', 5 * 360000)
            ->assertJsonPath('data.dot_thanh_toan.0.so_tien', 4 * 360000)
            ->assertJsonPath('data.dot_thanh_toan.1', ['dot' => 2, 'so_tien' => 360000, 'han' => '2026-12-21T09:00:00+07:00']);

        $kq = $this->postJson('/api/bookings', array_filter($payload))->assertCreated()->json('data');

        $chuoi = LichDinhKy::findOrFail($kq['series_id']);
        $this->assertSame('CHO_XAC_NHAN', $chuoi->trang_thai->value);
        $this->assertSame(5, $chuoi->tong_so_buoi);
        $this->assertSame(3, $chuoi->thu_trong_tuan);
        $this->assertSame([1, 1, 1, 1, 2], $chuoi->buoi->pluck('dot_thanh_toan')->all());
        $this->assertSame([1, 2, 3, 4, 5], $chuoi->buoi->pluck('so_thu_tu_buoi')->all());
        $this->assertCount(1, $kq['skipped']);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->gtNd->id, 'loai_thong_bao' => 'DINH_KY_MOI']);
    }

    public function test_dinh_ky_it_hon_2_buoi_hop_le_thi_422(): void
    {
        $this->gt->lichNghi()->create(['thoi_gian_bat_dau' => $this->vn('2026-11-25 00:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-26 00:00')]);

        $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload(['lap_lai_so_tuan' => 2, 'phuong_thuc_thanh_toan' => null])))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Lịch định kỳ cần ít nhất 2 buổi còn trống.')
            ->assertJsonCount(1, 'skipped');

        $this->assertSame(0, LichDinhKy::count());
    }

    public function test_nguoi_giu_tre_khong_tao_duoc_don(): void
    {
        $this->dangNhap($this->gtNd)->postJson('/api/bookings', $this->payload())->assertForbidden();
    }
}
