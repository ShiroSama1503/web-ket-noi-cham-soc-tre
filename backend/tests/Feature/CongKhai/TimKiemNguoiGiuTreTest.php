<?php

namespace Tests\Feature\CongKhai;

use App\Models\DanhGiaPhanHoi;
use App\Models\NguoiGiuTre;
use App\Models\TinhThanh;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 04 §2.5 — tìm kiếm, hồ sơ công khai, giờ trống, so sánh (03 §4, §7.3–7.4). */
class TimKiemNguoiGiuTreTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-16 08:00', 'Asia/Ho_Chi_Minh'));
    }

    /** Người giữ trẻ đã xác minh, kèm lịch [[thu, tu, den], ...]. */
    private function gtCongKhai(string $ten, array $lich = [], array $hoSo = [], ?int $gia = 120000): NguoiGiuTre
    {
        $nd = $this->nguoiGiuTre();
        $nd->forceFill(['ho_ten' => $ten])->save();
        $gt = $nd->nguoiGiuTre;
        $gt->forceFill(['trang_thai_kyc' => 'VERIFIED', 'dat_truoc_toi_thieu_gio' => 0, ...$hoSo])->save();
        foreach ($lich as [$thu, $tu, $den]) {
            $gt->lichLamViec()->create(['thu_trong_tuan' => $thu, 'gio_bat_dau' => $tu, 'gio_ket_thuc' => $den]);
        }
        if ($gia !== null) {
            $this->goiGia($gt, ['don_gia' => $gia]);
        }

        return $gt;
    }

    public function test_chi_hien_nguoi_verified_va_active_khong_lo_thong_tin_rieng(): void
    {
        $hien = $this->gtCongKhai('Phạm Thu Hà');
        $this->nguoiGiuTre(); // NOT_SUBMITTED
        $biKhoa = $this->gtCongKhai('Bị khóa');
        $biKhoa->nguoiDung->forceFill(['trang_thai' => 'SUSPENDED'])->save();

        $res = $this->getJson('/api/caregivers')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $hien->id)
            ->assertJsonPath('data.0.ho_ten', 'Phạm Thu Hà')
            ->assertJsonPath('data.0.hourly_rate', 120000)
            ->assertJsonMissingPath('data.0.schedule_match');

        $json = json_encode($res->json());
        foreach (['email', 'so_dien_thoai', 'ngan_hang', 'so_tai_khoan', 'duong_dan_storage'] as $cam) {
            $this->assertStringNotContainsString($cam, $json);
        }

        $this->getJson("/api/caregivers/{$biKhoa->id}")->assertNotFound()->assertJsonPath('message', 'Không tìm thấy hồ sơ người giữ trẻ.');
    }

    public function test_bo_loc_va_sap_xep(): void
    {
        $hn = TinhThanh::create(['ten' => 'Hà Nội']);
        $boi = $this->danhMuc('Bơi lội');
        $a = $this->gtCongKhai('An', [], ['tinh_thanh_id' => $hn->id, 'diem_danh_gia_tb' => 4.9, 'kinh_nghiem_nam' => 2, 'gioi_thieu' => 'Dạy bơi 100%'], 200000);
        $a->kyNang()->create(['danh_muc_ky_nang_id' => $boi->id, 'muc_do' => 'NANG_CAO']);
        $b = $this->gtCongKhai('Bình', [], ['diem_danh_gia_tb' => 4.5, 'kinh_nghiem_nam' => 8], 100000);
        $c = $this->gtCongKhai('Chi', [], ['diem_danh_gia_tb' => 4.7], null);

        $ids = fn ($q) => collect($this->getJson('/api/caregivers'.$q)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$a->id, $c->id, $b->id], $ids(''));
        $this->assertSame([$a->id], $ids("?skill_id={$boi->id}"));
        $this->assertSame([$a->id], $ids("?province_id={$hn->id}"));
        $this->assertSame([$a->id], $ids('?search=BƠI'));
        $this->assertSame([$a->id], $ids('?search=100%25'));
        $this->assertSame([$b->id], $ids('?search=bìn'));
        $this->assertSame([$b->id], $ids('?price_max=150000'));
        $this->assertSame([$a->id], $ids('?price_min=150000'));
        $this->assertSame([$b->id, $a->id, $c->id], $ids('?sort=price_asc'));
        $this->assertSame([$b->id, $a->id, $c->id], $ids('?sort=experience'));
        $this->assertSame([$a->id, $c->id], $ids('?min_rating=4.6'));

        $this->getJson('/api/caregivers?per_page=2&page=2')
            ->assertJsonPath('meta', ['current_page' => 2, 'per_page' => 2, 'total' => 3, 'last_page' => 2])
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/caregivers?per_page=51&sort=x')->assertUnprocessable()->assertJsonValidationErrors(['per_page', 'sort']);
    }

    public function test_loc_theo_lich_schedule_fit_va_tam_ngung_xep_cuoi(): void
    {
        $du = $this->gtCongKhai('Đủ', [[2, '18:00', '22:00'], [4, '18:00', '22:00']], ['diem_danh_gia_tb' => 4.0]);
        $mot = $this->gtCongKhai('Một', [[2, '18:00', '22:00']], ['diem_danh_gia_tb' => 5.0]);
        $tamNgung = $this->gtCongKhai('Tạm ngưng', [[2, '18:00', '22:00'], [4, '18:00', '22:00']], ['diem_danh_gia_tb' => 5.0, 'trang_thai_nhan_viec' => 'TAM_NGUNG']);
        $this->gtCongKhai('Không khớp', [[1, '07:00', '11:00']]);

        $res = $this->getJson('/api/caregivers?need_days=2,4&need_part=TOI')->assertOk();

        $this->assertSame([$du->id, $mot->id, $tamNgung->id], collect($res->json('data'))->pluck('id')->all());
        $res->assertJsonPath('data.0.schedule_match.dap_ung', 2)
            ->assertJsonPath('data.1.schedule_match', fn ($m) => $m['dap_ung'] === 1 && $m['tong'] === 2 && $m['chi_tiet'][1]['dap_ung'] === false)
            ->assertJsonPath('data.2.trang_thai_nhan_viec', 'TAM_NGUNG')
            ->assertJsonPath('meta.total', 3);

        $this->getJson('/api/caregivers?need_days=2&need_part=TOI&need_from=18:00')->assertUnprocessable();
        $this->getJson('/api/caregivers?need_days=8')->assertUnprocessable();
        $this->getJson('/api/caregivers?need_days=2&need_from=20:00&need_to=19:00')->assertUnprocessable()->assertJsonValidationErrors('need_to');
    }

    public function test_chi_tiet_co_lich_danh_gia_va_ten_rut_gon(): void
    {
        $gt = $this->gtCongKhai('Phạm Thu Hà', [[1, '07:30', '11:30']], ['ghi_chu_lich' => 'Báo trước 1 ngày']);
        $ph = $this->phuHuynh();
        $ph->forceFill(['ho_ten' => 'Lê Văn Minh'])->save();
        $tre = $ph->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        $don = $this->donDatLich($tre, $gt, 'COMPLETED');
        $dg = new DanhGiaPhanHoi(['diem_tong' => 5, 'nhan_xet' => 'Rất tận tâm']);
        $dg->forceFill(['don_dat_lich_id' => $don->id, 'nguoi_danh_gia_id' => $ph->id, 'nguoi_duoc_danh_gia_id' => $gt->nguoi_dung_id])->save();

        $this->getJson("/api/caregivers/{$gt->id}")
            ->assertOk()
            ->assertJsonPath('data.caregiver.ho_ten', 'Phạm Thu Hà')
            ->assertJsonPath('data.reviews.0.ten_phu_huynh', 'Lê M.')
            ->assertJsonPath('data.reviews.0.so_sao', 5)
            ->assertJsonPath('data.work_schedule.ghi_chu_lich', 'Báo trước 1 ngày')
            ->assertJsonPath('data.work_schedule.khung_gio.0', ['thu' => 1, 'bat_dau' => '07:30', 'ket_thuc' => '11:30'])
            ->assertJsonPath('data.work_schedule.chips', ['Sáng T2'])
            ->assertJsonPath('data.pricing_packages.0.don_gia', 120000);
    }

    public function test_free_time_chi_tra_khoang_thoi_gian(): void
    {
        $gt = $this->gtCongKhai('Hà', [[3, '07:00', '17:00']]);
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé Bí Mật']);
        $this->donDatLich($tre, $gt, 'CONFIRMED', [
            'thoi_gian_bat_dau' => CarbonImmutable::parse('2026-11-18 09:00', 'Asia/Ho_Chi_Minh'),
            'thoi_gian_ket_thuc' => CarbonImmutable::parse('2026-11-18 11:00', 'Asia/Ho_Chi_Minh'),
            'dia_chi_cham_soc' => 'Địa chỉ bí mật',
        ]);

        $res = $this->getJson("/api/caregivers/{$gt->id}/free-time?from=2026-11-18&to=2026-11-18")
            ->assertOk()
            ->assertJsonPath('data.0', ['ngay' => '2026-11-18', 'thu' => 3, 'con_trong' => [['start' => '07:00', 'end' => '08:30'], ['start' => '11:30', 'end' => '17:00']], 'nghi' => false]);
        $this->assertStringNotContainsString('Bí Mật', $res->getContent());
        $this->assertStringNotContainsString('bí mật', $res->getContent());

        $this->getJson("/api/caregivers/{$gt->id}/free-time")->assertOk()->assertJsonCount(14, 'data');
        $this->getJson("/api/caregivers/{$gt->id}/free-time?from=2026-11-16&to=2026-12-31")->assertUnprocessable();
    }

    public function test_so_sanh_toi_da_3_nguoi_giu_thu_tu(): void
    {
        $a = $this->gtCongKhai('A', [[2, '18:00', '22:00']]);
        $b = $this->gtCongKhai('B');
        $an = $this->nguoiGiuTre()->nguoiGiuTre; // chưa xác minh → bị bỏ qua

        $this->getJson("/api/caregivers/compare?ids={$b->id},{$an->id},{$a->id}&need_days=2&need_part=TOI")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $b->id)
            ->assertJsonPath('data.1.id', $a->id)
            ->assertJsonPath('data.1.schedule_match.dap_ung', 1)
            ->assertJsonPath('data.1.work_schedule.chips', ['Tối T3']);

        $this->getJson('/api/caregivers/compare?ids=1,2,3,4')->assertUnprocessable()->assertJsonPath('errors.ids.0', 'Chỉ so sánh được tối đa 3 người.');
    }
}
