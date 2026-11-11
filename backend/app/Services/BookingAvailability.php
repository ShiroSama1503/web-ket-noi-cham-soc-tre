<?php

namespace App\Services;

use App\Enums\TrangThaiDon;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\NguoiGiuTre;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Các kiểm tra theo TỪNG BUỔI của 03 §8.2 (#4, #9–#13). Dùng chung cho tạo đơn, báo giá,
 * chuỗi định kỳ (buổi lỗi bị bỏ qua) và lúc chấp nhận (kiểm tra lại #9–#11).
 * Trả về lỗi (không ném) để nơi gọi tự quyết định ném hay bỏ qua buổi.
 */
class BookingAvailability
{
    public function __construct(private readonly WorkScheduleService $lich) {}

    /**
     * @param  CarbonImmutable  $batDau  giờ VN
     * @param  array{tre_nho_id?: ?int, phu_huynh_id?: ?int, bo_qua_don_id?: ?int}  $boiCanh
     * @param  list<int>  $cacBuoc  các bước cần kiểm tra (mặc định tất cả)
     */
    public function kiemTra(NguoiGiuTre $gt, CarbonImmutable $batDau, CarbonImmutable $ketThuc, array $boiCanh = [], array $cacBuoc = [4, 9, 10, 11, 12, 13]): ?LoiNghiepVu
    {
        $boQua = $boiCanh['bo_qua_don_id'] ?? null;

        // #4 Tạm ngưng nhận việc
        if (in_array(4, $cacBuoc, true) && $this->lich->dangTamNgung($gt, $batDau)) {
            return LoiNghiepVu::khongHopLe('nguoi_giu_tre_id', $gt->tam_ngung_den
                ? 'Người giữ trẻ đang tạm ngưng nhận việc đến '.$gt->tam_ngung_den->format('d/m/Y').'.'
                : 'Người giữ trẻ đang tạm ngưng nhận việc.');
        }

        // #9 Nằm trọn trong MỘT khung giờ làm việc (khung đã gộp).
        if (in_array(9, $cacBuoc, true) && ! $this->trongKhungLamViec($gt, $batDau, $ketThuc)) {
            return LoiNghiepVu::khongHopLe('thoi_gian_bat_dau', 'Khung giờ này nằm ngoài thời gian làm việc của người giữ trẻ.');
        }

        // #10 Không giao lịch nghỉ
        if (in_array(10, $cacBuoc, true) && $gt->lichNghi()
            ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($ketThuc))
            ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($batDau))
            ->exists()) {
            return LoiNghiepVu::xungDot('Khung giờ này đang nằm trong lịch nghỉ của người giữ trẻ.', 'TRUNG_LICH_NGHI');
        }

        // #11 Không giao ca đã nhận, tính cả nghỉ giữa ca
        if (in_array(11, $cacBuoc, true)) {
            $daNhan = fn (int $dem) => $gt->donDatLich()
                ->whereIn('trang_thai', TrangThaiDon::giuLich())
                ->when($boQua, fn (Builder $q) => $q->whereKeyNot($boQua))
                ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($ketThuc->addMinutes($dem)))
                ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($batDau->subMinutes($dem)))
                ->exists();

            if ($daNhan(0)) {
                return LoiNghiepVu::xungDot('Khung giờ này đã có ca được xác nhận.', 'TRUNG_CA_DA_NHAN');
            }
            if ($gt->nghi_giua_ca_phut > 0 && $daNhan($gt->nghi_giua_ca_phut)) {
                return LoiNghiepVu::xungDot("Người giữ trẻ cần ít nhất {$gt->nghi_giua_ca_phut} phút giữa hai ca.", 'NGHI_GIUA_CA');
            }
        }

        $treId = $boiCanh['tre_nho_id'] ?? null;
        $giaoGio = fn (Builder $q) => $q
            ->when($boQua, fn (Builder $w) => $w->whereKeyNot($boQua))
            ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($ketThuc))
            ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($batDau));

        // #13 (kiểm trước #12 để báo đúng lý do): đã gửi yêu cầu PENDING trùng cho cùng người, cùng bé.
        if (in_array(13, $cacBuoc, true) && $treId && DonDatLich::query()
            ->where('nguoi_giu_tre_id', $gt->id)
            ->where('tre_nho_id', $treId)
            ->where('phu_huynh_id', $boiCanh['phu_huynh_id'] ?? 0)
            ->where('trang_thai', TrangThaiDon::PENDING)
            ->tap($giaoGio)
            ->exists()) {
            return LoiNghiepVu::xungDot('Bạn đã gửi yêu cầu cho khung giờ này.', 'DA_GUI_YEU_CAU');
        }

        // #12 Bé không có đơn hoạt động khác giao giờ (với bất kỳ người giữ trẻ nào).
        if (in_array(12, $cacBuoc, true) && $treId && DonDatLich::query()
            ->where('tre_nho_id', $treId)
            ->whereIn('trang_thai', TrangThaiDon::dangHoatDong())
            ->tap($giaoGio)
            ->exists()) {
            return LoiNghiepVu::xungDot('Bé đã có lịch hẹn khác trong khung giờ này.', 'TRE_TRUNG_LICH');
        }

        return null;
    }

    public function trongKhungLamViec(NguoiGiuTre $gt, CarbonImmutable $batDau, CarbonImmutable $ketThuc): bool
    {
        $bd = BusinessTime::toLocal($batDau);
        $kt = BusinessTime::toLocal($ketThuc);
        $can = [$bd->hour * 60 + $bd->minute, $kt->isSameDay($bd) ? $kt->hour * 60 + $kt->minute : 1440];

        foreach ($this->lich->khungTheoThu($gt)[$bd->dayOfWeekIso] as [$tu, $den]) {
            if ($tu <= $can[0] && $den >= $can[1]) {
                return true;
            }
        }

        return false;
    }
}
