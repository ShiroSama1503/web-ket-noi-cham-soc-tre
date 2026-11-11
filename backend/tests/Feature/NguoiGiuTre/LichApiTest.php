<?php

namespace Tests\Feature\NguoiGiuTre;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 04 §2.9 — /caregiver/work-schedule và /caregiver/blocked-times (03 §7.1, §7.5). */
class LichApiTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-16 08:00', 'Asia/Ho_Chi_Minh'));
    }

    private function vn(string $t): CarbonImmutable
    {
        return CarbonImmutable::parse($t, 'Asia/Ho_Chi_Minh');
    }

    public function test_cap_nhat_va_xem_thoi_gian_lam_viec(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->putJson('/api/caregiver/work-schedule', [
            'khung_gio' => [['thu' => 1, 'bat_dau' => '07:00', 'ket_thuc' => '09:00'], ['thu' => 1, 'bat_dau' => '08:30', 'ket_thuc' => '11:00']],
            'ghi_chu_lich' => 'Có thể làm tối muộn',
            'nghi_giua_ca_phut' => 45,
            'dat_truoc_toi_da_tuan' => 4,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Đã cập nhật thời gian làm việc.')
            ->assertJsonPath('data.khung_gio', [['thu' => 1, 'bat_dau' => '07:00', 'ket_thuc' => '11:00']])
            ->assertJsonPath('data.nghi_giua_ca_phut', 45)
            ->assertJsonPath('affected_bookings', [])
            ->assertJsonMissingPath('warning');

        $this->getJson('/api/caregiver/work-schedule')->assertOk()->assertJsonPath('data.dat_truoc_toi_da_tuan', 4);
    }

    public function test_validation_lich(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->putJson('/api/caregiver/work-schedule', ['khung_gio' => [['thu' => 1, 'bat_dau' => '07:15', 'ket_thuc' => '09:00']]])
            ->assertUnprocessable()
            ->assertJsonPath('errors.khung_gio.0', 'Khung giờ không hợp lệ (bước 30 phút, giờ kết thúc phải sau giờ bắt đầu).');

        $this->putJson('/api/caregiver/work-schedule', ['khung_gio' => [['thu' => 8, 'bat_dau' => '7h', 'ket_thuc' => '09:00']], 'nghi_giua_ca_phut' => 20])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['khung_gio.0.thu', 'khung_gio.0.bat_dau', 'nghi_giua_ca_phut']);

        $this->putJson('/api/caregiver/work-schedule', [])->assertUnprocessable()->assertJsonValidationErrors('khung_gio');
    }

    public function test_canh_bao_don_da_nhan_ngoai_lich_moi(): void
    {
        $nd = $this->nguoiGiuTre();
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        $don = $this->donDatLich($tre, $nd->nguoiGiuTre, 'ACCEPTED', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-18 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 11:00'),
        ]);

        $this->dangNhap($nd)->putJson('/api/caregiver/work-schedule', ['khung_gio' => [['thu' => 3, 'bat_dau' => '18:00', 'ket_thuc' => '22:00']]])
            ->assertOk()
            ->assertJsonPath('affected_bookings.0.id', $don->id)
            ->assertJsonPath('warning', fn ($w) => str_contains($w, 'vẫn giữ nguyên'));
    }

    public function test_tao_nghi_trung_ca_da_nhan_thi_422(): void
    {
        $nd = $this->nguoiGiuTre();
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        $this->donDatLich($tre, $nd->nguoiGiuTre, 'CONFIRMED', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-18 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 11:00'),
        ]);

        $this->dangNhap($nd)->postJson('/api/caregiver/blocked-times', ['thoi_gian_bat_dau' => '2026-11-18', 'ca_ngay' => true])
            ->assertUnprocessable()
            ->assertJsonPath('errors.thoi_gian_bat_dau.0', 'Khoảng nghỉ trùng với ca đã được xác nhận.');
        $this->assertSame(0, $nd->nguoiGiuTre->lichNghi()->count());
    }

    public function test_nghi_trung_don_pending_thi_tu_choi_tu_dong_co_lich_su_va_thong_bao(): void
    {
        $nd = $this->nguoiGiuTre();
        $ph = $this->phuHuynh();
        $tre = $ph->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        $pending = $this->donDatLich($tre, $nd->nguoiGiuTre, 'PENDING', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-19 14:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-19 16:00'),
        ]);
        $ngoai = $this->donDatLich($tre, $nd->nguoiGiuTre, 'PENDING', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-19 18:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-19 19:00'),
        ]);

        $this->dangNhap($nd)->postJson('/api/caregiver/blocked-times', [
            'thoi_gian_bat_dau' => '2026-11-19T13:00', 'thoi_gian_ket_thuc' => '2026-11-19T17:00', 'ly_do' => 'Đi khám bệnh',
        ])
            ->assertCreated()
            ->assertJsonPath('auto_rejected_bookings', [$pending->id])
            ->assertJsonPath('data.thoi_gian_bat_dau', '2026-11-19T13:00:00+07:00')
            ->assertJsonPath('data.ca_ngay', false);

        $pending->refresh();
        $this->assertSame('REJECTED', $pending->trang_thai->value);
        $this->assertSame('Người giữ trẻ đã báo nghỉ khung giờ này.', $pending->ly_do_tu_choi);
        $this->assertSame('PENDING', $ngoai->fresh()->trang_thai->value);
        $this->assertDatabaseHas('lich_su_trang_thai_don', [
            'don_dat_lich_id' => $pending->id, 'trang_thai_cu' => 'PENDING', 'trang_thai_moi' => 'REJECTED', 'loai_tac_nhan' => 'SYSTEM',
        ]);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $ph->id, 'loai_thong_bao' => 'YEU_CAU_TU_DONG_TU_CHOI', 'don_dat_lich_id' => $pending->id]);
    }

    public function test_nghi_nhieu_ngay_danh_sach_va_xoa(): void
    {
        $nd = $this->nguoiGiuTre();
        $khac = $this->nguoiGiuTre()->nguoiGiuTre->lichNghi()->create([
            'thoi_gian_bat_dau' => $this->vn('2026-11-20 00:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-21 00:00'),
        ]);
        $nd->nguoiGiuTre->lichNghi()->create([
            'thoi_gian_bat_dau' => $this->vn('2026-11-10 00:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-11 00:00'),
        ]);
        $this->dangNhap($nd);

        $id = $this->postJson('/api/caregiver/blocked-times', ['thoi_gian_bat_dau' => '2027-02-15', 'thoi_gian_ket_thuc' => '2027-02-18', 'ca_ngay' => true])
            ->assertCreated()
            ->assertJsonPath('data.thoi_gian_bat_dau', '2027-02-15T00:00:00+07:00')
            ->assertJsonPath('data.thoi_gian_ket_thuc', '2027-02-19T00:00:00+07:00')
            ->json('data.id');

        $this->getJson('/api/caregiver/blocked-times')->assertOk()->assertJsonCount(1, 'data');

        $this->deleteJson("/api/caregiver/blocked-times/{$khac->id}")->assertNotFound();
        $this->deleteJson("/api/caregiver/blocked-times/{$id}")->assertOk()->assertJsonPath('message', 'Đã xóa khoảng nghỉ.');

        $this->postJson('/api/caregiver/blocked-times', ['thoi_gian_bat_dau' => '2026-11-20T10:00', 'thoi_gian_ket_thuc' => '2026-11-20T09:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('thoi_gian_ket_thuc');
        $this->postJson('/api/caregiver/blocked-times', ['thoi_gian_bat_dau' => '2026-11-01T10:00', 'thoi_gian_ket_thuc' => '2026-11-01T12:00'])
            ->assertUnprocessable()->assertJsonPath('errors.thoi_gian_ket_thuc.0', 'Khoảng nghỉ đã qua, không thể tạo.');
    }
}
