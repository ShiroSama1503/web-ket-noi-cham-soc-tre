<?php

namespace Tests\Feature\DatLich;

use App\Models\DanhGiaPhanHoi;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 03 §11 (chốt 11/11/2026) — phụ huynh đánh giá 1 lần / hợp đồng từ lịch sử hợp đồng, không sửa. */
class DanhGiaTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    private const DIEM = ['diem_an_toan' => 5, 'diem_chuyen_mon' => 4, 'diem_thai_do' => 4, 'nhan_xet' => 'Rất tận tâm với bé.'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
    }

    private function donHoanThanh(string $ngay = '2026-11-18', array $ghiDe = []): DonDatLich
    {
        return $this->donDatLich($this->tre, $this->gt, 'COMPLETED', [
            'thoi_gian_bat_dau' => $this->vn("{$ngay} 09:00"), 'thoi_gian_ket_thuc' => $this->vn("{$ngay} 12:00"),
            'thoi_diem_xac_nhan_hoan_tat' => $this->vn("{$ngay} 13:00"), 'so_tien_da_tra' => 240000, 'trang_thai_tam_giu' => 'DA_GIAI_NGAN',
            ...$ghiDe,
        ]);
    }

    public function test_danh_gia_don_le_mot_lan_tu_lich_su_hop_dong(): void
    {
        $don = $this->donHoanThanh();
        $this->travelTo($this->vn('2026-11-19 08:00'));
        $this->dangNhap($this->ph);

        $this->getJson('/api/contracts')
            ->assertOk()
            ->assertJsonPath('meta.cho_danh_gia', 1)
            ->assertJsonPath('data.0.loai', 'DON_LE')
            ->assertJsonPath('data.0.ma', "#{$don->id}")
            ->assertJsonPath('data.0.co_the_danh_gia', true)
            ->assertJsonPath('data.0.han_danh_gia', '2026-12-02T13:00:00+07:00')
            ->assertJsonPath('data.0.danh_gia', null);
        $this->getJson("/api/bookings/{$don->id}")->assertJsonPath('data.can', ['review']);

        $this->postJson("/api/bookings/{$don->id}/review", self::DIEM)
            ->assertCreated()->assertJsonPath('data.diem_tong', 4); // round((5+4+4)/3)

        $gt = $this->gt->fresh();
        $this->assertSame(4.0, $gt->diem_danh_gia_tb);
        $this->assertSame(1, $gt->so_luot_danh_gia);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->gtNd->id, 'loai_thong_bao' => 'DANH_GIA_MOI']);

        $this->postJson("/api/bookings/{$don->id}/review", self::DIEM)->assertStatus(409)->assertJsonPath('message', 'Bạn đã đánh giá hợp đồng này.');
        $this->putJson('/api/reviews/'.DanhGiaPhanHoi::firstOrFail()->id, self::DIEM)->assertNotFound(); // không có sửa
        $this->getJson('/api/contracts?chua_danh_gia=1')->assertJsonCount(0, 'data');
        $this->getJson('/api/contracts')->assertJsonPath('data.0.danh_gia.diem_an_toan', 5)->assertJsonPath('data.0.co_the_danh_gia', false);
        $this->getJson("/api/bookings/{$don->id}")->assertJsonPath('data.can', []);

        // Hồ sơ công khai hiển thị đánh giá.
        $this->getJson("/api/caregivers/{$this->gt->id}")->assertJsonPath('data.reviews.0.nhan_xet', 'Rất tận tâm với bé.');
    }

    public function test_dieu_kien_danh_gia(): void
    {
        $chuaXong = $this->donDatLich($this->tre, $this->gt, 'CONFIRMED');
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$chuaXong->id}/review", self::DIEM)->assertStatus(409)->assertJsonPath('code', 'CHUA_HOAN_THANH');
        $this->postJson("/api/bookings/{$chuaXong->id}/review", ['diem_an_toan' => 6])->assertUnprocessable()->assertJsonValidationErrors(['diem_an_toan', 'diem_chuyen_mon', 'diem_thai_do']);

        $don = $this->donHoanThanh();
        $this->travelTo($this->vn('2026-12-02 13:01')); // quá 14 ngày
        $this->postJson("/api/bookings/{$don->id}/review", self::DIEM)->assertStatus(409)->assertJsonPath('code', 'HET_HAN_DANH_GIA');

        $this->dangNhap($this->gtNd)->postJson("/api/bookings/{$don->id}/review", self::DIEM)->assertForbidden();
        $this->dangNhap($this->phuHuynh())->postJson("/api/bookings/{$don->id}/review", self::DIEM)->assertNotFound();
    }

    public function test_chuoi_dinh_ky_danh_gia_mot_lan_khi_ca_chuoi_ket_thuc(): void
    {
        $chuoi = LichDinhKy::create([
            'phu_huynh_id' => $this->ph->phuHuynh->id, 'nguoi_giu_tre_id' => $this->gt->id, 'tre_nho_id' => $this->tre->id,
            'bang_gia_dich_vu_id' => $this->goi->id, 'thu_trong_tuan' => 3, 'ngay_bat_dau' => '2026-11-18', 'so_tuan' => 3,
            'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '12:00', 'trang_thai' => 'DANG_HIEU_LUC', 'tong_so_buoi' => 3,
        ]);
        $buoi = [];
        foreach (['2026-11-18', '2026-11-25', '2026-12-02'] as $i => $ngay) {
            $buoi[] = $this->donHoanThanh($ngay, ['lich_dinh_ky_id' => $chuoi->id, 'so_thu_tu_buoi' => $i + 1, 'dot_thanh_toan' => 1, 'bang_gia_dich_vu_id' => $this->goi->id]);
        }
        $buoi[2]->forceFill(['trang_thai' => 'CONFIRMED', 'thoi_diem_xac_nhan_hoan_tat' => null, 'trang_thai_tam_giu' => 'DA_THANH_TOAN_DU'])->save();
        $this->travelTo($this->vn('2026-11-26 08:00'));
        $this->dangNhap($this->ph);

        $this->postJson("/api/bookings/{$buoi[0]->id}/review", self::DIEM)->assertStatus(409)->assertJsonPath('code', 'DANH_GIA_THEO_CHUOI');
        $this->postJson("/api/recurring-bookings/{$chuoi->id}/review", self::DIEM)->assertStatus(409)->assertJsonPath('code', 'CHUA_HOAN_THANH');
        $this->getJson('/api/contracts')->assertJsonCount(0, 'data');

        // Buổi cuối hoàn thành → chuỗi HOAN_THANH → 1 hợp đồng để đánh giá.
        $buoi[2]->forceFill(['trang_thai' => 'COMPLETED', 'thoi_diem_xac_nhan_hoan_tat' => $this->vn('2026-12-02 13:00')])->save();
        $chuoi->forceFill(['trang_thai' => 'HOAN_THANH'])->save();
        $this->travelTo($this->vn('2026-12-03 08:00'));

        $this->getJson('/api/contracts')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.loai', 'DINH_KY')
            ->assertJsonPath('data.0.ma', "DK{$chuoi->id}")
            ->assertJsonPath('data.0.so_buoi_hoan_thanh', 3)
            ->assertJsonPath('data.0.tong_tien', 3 * 240000)
            ->assertJsonPath('data.0.han_danh_gia', '2026-12-16T13:00:00+07:00');

        $this->postJson("/api/recurring-bookings/{$chuoi->id}/review", ['diem_an_toan' => 5, 'diem_chuyen_mon' => 5, 'diem_thai_do' => 4])->assertCreated()->assertJsonPath('data.diem_tong', 5);
        $this->postJson("/api/recurring-bookings/{$chuoi->id}/review", self::DIEM)->assertStatus(409);
        $this->assertSame(1, DanhGiaPhanHoi::count());
        $this->assertSame(5.0, $this->gt->fresh()->diem_danh_gia_tb);

        $this->dangNhap($this->gtNd)->getJson('/api/reviews/mine')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.lich_dinh_ky_id', $chuoi->id);
    }

    public function test_tinh_lai_diem_dong_bo_va_chi_cham_dong_lech(): void
    {
        $don = $this->donHoanThanh();
        $this->travelTo($this->vn('2026-11-19 08:00'));
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$don->id}/review", self::DIEM)->assertCreated();
        $this->gt->forceFill(['diem_danh_gia_tb' => 1.5, 'so_luot_danh_gia' => 9])->save();

        $this->artisan('ratings:recalculate')->expectsOutput('Đã cập nhật: 1');
        $this->artisan('ratings:recalculate')->expectsOutput('Đã cập nhật: 0');
        $this->assertSame([4.0, 1], [$this->gt->fresh()->diem_danh_gia_tb, $this->gt->fresh()->so_luot_danh_gia]);
    }
}
