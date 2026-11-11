<?php

namespace Tests\Feature\NguoiGiuTre;

use App\Exceptions\LoiNghiepVu;
use App\Models\NguoiGiuTre;
use App\Services\WorkScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 08 §1 — WorkScheduleService (lưu, tóm tắt, freeRanges) và schedule_match (03 §7). */
class WorkScheduleServiceTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    private WorkScheduleService $lich;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lich = app(WorkScheduleService::class);
        // Thứ Hai 16/11/2026 08:00 giờ VN.
        $this->travelTo(CarbonImmutable::parse('2026-11-16 08:00', 'Asia/Ho_Chi_Minh'));
    }

    private function gt(array $caiDat = []): NguoiGiuTre
    {
        $gt = $this->nguoiGiuTre()->nguoiGiuTre;
        $gt->forceFill(['dat_truoc_toi_thieu_gio' => 0, 'nghi_giua_ca_phut' => 0, ...$caiDat])->save();

        return $gt;
    }

    private function khung(int $thu, string $tu, string $den): array
    {
        return ['thu' => $thu, 'bat_dau' => $tu, 'ket_thuc' => $den];
    }

    private function vn(string $thoiGian): CarbonImmutable
    {
        return CarbonImmutable::parse($thoiGian, 'Asia/Ho_Chi_Minh');
    }

    // ---- Lưu ------------------------------------------------------------------

    public function test_gop_khung_chong_va_noi_nhau(): void
    {
        $gt = $this->gt();
        $this->lich->luu($gt, [
            $this->khung(1, '07:00', '09:00'), $this->khung(1, '08:30', '11:00'),
            $this->khung(2, '07:00', '09:00'), $this->khung(2, '09:00', '11:00'),
            $this->khung(3, '18:00', '24:00'),
        ], []);

        $this->assertSame(
            [['thu' => 1, 'bat_dau' => '07:00', 'ket_thuc' => '11:00'], ['thu' => 2, 'bat_dau' => '07:00', 'ket_thuc' => '11:00'], ['thu' => 3, 'bat_dau' => '18:00', 'ket_thuc' => '24:00']],
            $this->lich->workSchedule($gt->fresh())['khung_gio'],
        );
        $this->assertSame(3, $gt->lichLamViec()->count());
    }

    public function test_gio_le_hoac_ket_thuc_truoc_bat_dau_thi_422(): void
    {
        foreach ([['07:15', '09:00'], ['09:00', '09:00'], ['10:00', '08:00']] as [$tu, $den]) {
            try {
                $this->lich->luu($this->gt(), [$this->khung(1, $tu, $den)], []);
                $this->fail("{$tu}–{$den} phải bị từ chối");
            } catch (LoiNghiepVu $e) {
                $this->assertSame(422, $e->status);
                $this->assertSame('Khung giờ không hợp lệ (bước 30 phút, giờ kết thúc phải sau giờ bắt đầu).', $e->getMessage());
            }
        }
    }

    public function test_doi_lich_khong_doi_don_da_nhan_va_tra_affected_bookings(): void
    {
        $gt = $this->gt();
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        // Thứ Tư 18/11 09:00–11:00 (đã nhận) và 19:00–21:00 (PENDING).
        $daNhan = $this->donDatLich($tre, $gt, 'CONFIRMED', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-18 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 11:00'),
        ]);
        $this->donDatLich($tre, $gt, 'PENDING', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-18 19:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 21:00'),
        ]);

        $affected = $this->lich->luu($gt, [$this->khung(3, '18:00', '22:00')], []);

        $this->assertSame([['id' => $daNhan->id, 'ngay' => '2026-11-18', 'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '11:00']], $affected);
        $this->assertSame('CONFIRMED', $daNhan->fresh()->trang_thai->value);

        $this->assertSame([], $this->lich->luu($gt, [$this->khung(3, '08:00', '12:00')], []));
    }

    public function test_dang_nhan_viec_xoa_ngay_tam_ngung(): void
    {
        $gt = $this->gt(['trang_thai_nhan_viec' => 'TAM_NGUNG', 'tam_ngung_den' => '2026-11-30']);

        $this->lich->luu($gt, [], ['trang_thai_nhan_viec' => 'DANG_NHAN', 'ghi_chu_lich' => '  ']);

        $gt->refresh();
        $this->assertSame('DANG_NHAN', $gt->trang_thai_nhan_viec->value);
        $this->assertNull($gt->tam_ngung_den);
        $this->assertNull($gt->ghi_chu_lich);
    }

    // ---- Tóm tắt ----------------------------------------------------------------

    public function test_tom_tat_chip_buoi_va_tong_gio(): void
    {
        $gt = $this->gt();
        $khung = [];
        foreach ([1, 2, 3, 4, 5] as $thu) {
            $khung[] = $this->khung($thu, '07:30', '11:30');
            $khung[] = $this->khung($thu, '18:00', '22:00');
        }
        $khung[] = $this->khung(6, '08:00', '17:00');
        $this->lich->luu($gt, $khung, []);

        $ws = $this->lich->workSchedule($gt->fresh());

        $this->assertSame('Thứ 2 – Thứ 6: 07:30–11:30, 18:00–22:00 · Thứ 7: 08:00–17:00 · Chủ Nhật: nghỉ', $ws['tom_tat']);
        $this->assertSame(['Sáng T2–T6', 'Tối T2–T6', 'Cả ngày T7'], $ws['chips']);
        $this->assertSame(49, $ws['tong_gio_tuan']);
        $this->assertSame(['SANG', 'TOI'], $ws['buoi_theo_thu']['1']);
        $this->assertSame(['SANG', 'CHIEU'], $ws['buoi_theo_thu']['6']);
        $this->assertSame([], $ws['buoi_theo_thu']['7']);
    }

    public function test_tom_tat_thu_khong_lien_tiep_va_ranh_gioi_buoi(): void
    {
        $gt = $this->gt();
        $this->lich->luu($gt, [
            $this->khung(2, '17:30', '21:00'), $this->khung(4, '17:30', '21:00'),
            $this->khung(6, '06:00', '12:00'), $this->khung(7, '06:00', '12:00'),
        ], []);

        $ws = $this->lich->workSchedule($gt->fresh());

        $this->assertSame('Thứ 3, Thứ 5: 17:30–21:00 · Thứ 7, Chủ Nhật: 06:00–12:00 · Thứ 2, Thứ 4, Thứ 6: nghỉ', $ws['tom_tat']);
        // 17:30–21:00 giao cả Chiều (đến 18:00) và Tối; 06:00–12:00 chỉ là Sáng (12:00 là ranh giới).
        $this->assertSame(['CHIEU', 'TOI'], $ws['buoi_theo_thu']['2']);
        $this->assertSame(['SANG'], $ws['buoi_theo_thu']['6']);
        $this->assertSame(['Chiều T3, T5', 'Tối T3, T5', 'Sáng T7, CN'], $ws['chips']);
        $this->assertSame('Chưa khai báo thời gian làm việc', $this->lich->tomTat(array_fill_keys(range(1, 7), []))['tom_tat']);
    }

    // ---- freeRanges ---------------------------------------------------------------

    public function test_free_ranges_tru_ca_da_nhan_kem_nghi_giua_ca_va_ngay_nghi(): void
    {
        $gt = $this->gt(['nghi_giua_ca_phut' => 30]);
        $this->lich->luu($gt, [$this->khung(3, '07:00', '17:00'), $this->khung(4, '07:00', '17:00'), $this->khung(5, '07:00', '17:00')], []);
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        // Thứ Tư: ca 09:00–11:00 đã nhận; ca PENDING 13:00–15:00 không trừ.
        $this->donDatLich($tre, $gt, 'ACCEPTED', ['thoi_gian_bat_dau' => $this->vn('2026-11-18 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 11:00')]);
        $this->donDatLich($tre, $gt, 'PENDING', ['thoi_gian_bat_dau' => $this->vn('2026-11-18 13:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-18 15:00')]);
        // Thứ Năm nghỉ theo giờ 12:00–14:00; Thứ Sáu nghỉ cả ngày.
        $gt->lichNghi()->create(['thoi_gian_bat_dau' => $this->vn('2026-11-19 12:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-19 14:00')]);
        $gt->lichNghi()->create(['thoi_gian_bat_dau' => $this->vn('2026-11-20 00:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-21 00:00'), 'ca_ngay' => true]);

        $ngay = collect($this->lich->freeRanges($gt->fresh(), $this->vn('2026-11-18'), $this->vn('2026-11-20')))->keyBy('ngay');

        $this->assertSame([['start' => '07:00', 'end' => '08:30'], ['start' => '11:30', 'end' => '17:00']], $ngay['2026-11-18']['con_trong']);
        $this->assertSame([['start' => '07:00', 'end' => '12:00'], ['start' => '14:00', 'end' => '17:00']], $ngay['2026-11-19']['con_trong']);
        $this->assertFalse($ngay['2026-11-19']['nghi']);
        $this->assertSame([], $ngay['2026-11-20']['con_trong']);
        $this->assertTrue($ngay['2026-11-20']['nghi']);
    }

    public function test_free_ranges_dat_truoc_toi_thieu_cua_so_toi_da_va_tam_ngung(): void
    {
        $gt = $this->gt(['dat_truoc_toi_thieu_gio' => 3, 'dat_truoc_toi_da_tuan' => 1]);
        $this->lich->luu($gt, [$this->khung(1, '07:00', '17:00')], []);

        // Hôm nay 08:00 + 3 giờ → chỉ còn từ 11:00. Thứ Hai tuần sau (23/11) = đúng 7 ngày → còn trong cửa sổ.
        $ngay = collect($this->lich->freeRanges($gt->fresh(), $this->vn('2026-11-10'), $this->vn('2026-12-31')))->keyBy('ngay');

        $this->assertSame('2026-11-16', $ngay->keys()->first());
        $this->assertSame('2026-11-23', $ngay->keys()->last());
        $this->assertSame([['start' => '11:00', 'end' => '17:00']], $ngay['2026-11-16']['con_trong']);
        $this->assertSame([['start' => '07:00', 'end' => '17:00']], $ngay['2026-11-23']['con_trong']);

        $gt->forceFill(['trang_thai_nhan_viec' => 'TAM_NGUNG', 'tam_ngung_den' => '2026-11-20'])->save();
        $ngay = collect($this->lich->freeRanges($gt->fresh(), $this->vn('2026-11-16'), $this->vn('2026-11-23')))->keyBy('ngay');

        $this->assertSame([], $ngay['2026-11-16']['con_trong']);
        $this->assertSame([['start' => '07:00', 'end' => '17:00']], $ngay['2026-11-23']['con_trong']);
    }

    public function test_free_ranges_mui_gio_quanh_nua_dem(): void
    {
        $gt = $this->gt();
        $this->lich->luu($gt, [$this->khung(3, '00:00', '03:00'), $this->khung(2, '21:00', '24:00')], []);
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        // 00:00–01:00 Thứ Tư giờ VN = 17:00–18:00 UTC Thứ Ba.
        $this->donDatLich($tre, $gt, 'CONFIRMED', [
            'thoi_gian_bat_dau' => CarbonImmutable::parse('2026-11-17T17:00:00Z'),
            'thoi_gian_ket_thuc' => CarbonImmutable::parse('2026-11-17T18:00:00Z'),
        ]);

        $ngay = collect($this->lich->freeRanges($gt->fresh(), $this->vn('2026-11-17'), $this->vn('2026-11-18')))->keyBy('ngay');

        $this->assertSame([['start' => '21:00', 'end' => '24:00']], $ngay['2026-11-17']['con_trong']);
        $this->assertSame([['start' => '01:00', 'end' => '03:00']], $ngay['2026-11-18']['con_trong']);
    }

    // ---- schedule_match ---------------------------------------------------------

    public function test_schedule_match_theo_buoi_va_theo_gio(): void
    {
        $canToi = ['thu' => [2, 4], 'buoi' => 'TOI', 'tu' => null, 'den' => null, 'con_trong' => false];

        $caHai = $this->gt();
        $this->lich->luu($caHai, [$this->khung(2, '18:00', '22:00'), $this->khung(4, '18:00', '22:00')], []);
        $this->assertSame(['dap_ung' => 2, 'tong' => 2], array_slice($this->lich->scheduleMatch($caHai->fresh(), $canToi), 0, 2));

        $chiT3 = $this->gt();
        $this->lich->luu($chiT3, [$this->khung(2, '18:00', '22:00')], []);
        $khop = $this->lich->scheduleMatch($chiT3->fresh(), $canToi);
        $this->assertSame(1, $khop['dap_ung']);
        $this->assertSame(['thu' => 4, 'can' => 'Tối', 'dap_ung' => false], $khop['chi_tiet'][1]);

        $muon = $this->gt();
        $this->lich->luu($muon, [$this->khung(2, '18:30', '22:00')], []);
        $khop = $this->lich->scheduleMatch($muon->fresh(), ['thu' => [2], 'buoi' => null, 'tu' => '18:00', 'den' => '19:30', 'con_trong' => false]);
        $this->assertSame(0, $khop['dap_ung']);
        $this->assertSame('18:00–19:30', $khop['chi_tiet'][0]['can']);
    }

    public function test_schedule_match_chi_con_trong_2_tuan(): void
    {
        $gt = $this->gt();
        $this->lich->luu($gt, [$this->khung(3, '18:00', '22:00')], []);
        $can = ['thu' => [3], 'buoi' => null, 'tu' => '18:00', 'den' => '20:00', 'con_trong' => true];
        $this->assertSame(1, $this->lich->scheduleMatch($gt->fresh(), $can)['dap_ung']);

        // Kín cả 2 Thứ Tư trong 14 ngày tới → không còn đáp ứng.
        $tre = $this->phuHuynh()->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        foreach (['2026-11-18', '2026-11-25'] as $ngay) {
            $this->donDatLich($tre, $gt, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn("{$ngay} 18:00"), 'thoi_gian_ket_thuc' => $this->vn("{$ngay} 20:00")]);
        }
        $this->assertSame(0, $this->lich->scheduleMatch($gt->fresh(), $can)['dap_ung']);
    }
}
