<?php

namespace App\Services;

use App\Enums\TrangThaiDon;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\LichNghiDotXuat;
use App\Models\NguoiGiuTre;
use Illuminate\Support\Facades\DB;

/** Nghỉ đột xuất của người giữ trẻ (03 §7.5). */
class LichNghiService
{
    public const LY_DO_TU_CHOI = 'Người giữ trẻ đã báo nghỉ khung giờ này.';

    public function __construct(
        private readonly BookingStatusService $trangThai,
        private readonly NotificationService $thongBao,
    ) {}

    /**
     * Ba cách tạo: nghỉ cả ngày / nhiều ngày (`ca_ngay` = true, tính trọn ngày VN từ ngày bắt đầu
     * đến hết ngày kết thúc) hoặc nghỉ theo giờ.
     * - Trùng đơn đã nhận → 422.
     * - Trùng đơn PENDING → đơn tự REJECTED (SYSTEM) + thông báo phụ huynh.
     *
     * @param  array{thoi_gian_bat_dau:string, thoi_gian_ket_thuc?:?string, ly_do?:?string, ca_ngay?:bool}  $duLieu
     * @return array{0: LichNghiDotXuat, 1: list<int>} [khoảng nghỉ, id các đơn bị tự từ chối]
     */
    public function tao(NguoiGiuTre $gt, array $duLieu): array
    {
        $caNgay = (bool) ($duLieu['ca_ngay'] ?? false);
        $batDau = BusinessTime::parseInput($duLieu['thoi_gian_bat_dau']);
        $ketThuc = BusinessTime::parseInput($duLieu['thoi_gian_ket_thuc'] ?? $duLieu['thoi_gian_bat_dau']);

        if ($caNgay) {
            $batDau = $batDau->startOfDay();
            $ketThuc = $ketThuc->startOfDay()->addDay();
        }

        if ($ketThuc->lte($batDau)) {
            throw LoiNghiepVu::khongHopLe('thoi_gian_ket_thuc', 'Thời gian kết thúc phải sau thời gian bắt đầu.');
        }
        if ($ketThuc->lte(BusinessTime::now())) {
            throw LoiNghiepVu::khongHopLe('thoi_gian_ket_thuc', 'Khoảng nghỉ đã qua, không thể tạo.');
        }

        $lyDo = trim((string) ($duLieu['ly_do'] ?? '')) ?: null;

        return DB::transaction(function () use ($gt, $batDau, $ketThuc, $caNgay, $lyDo) {
            NguoiGiuTre::whereKey($gt->id)->lockForUpdate()->first();

            $trung = fn () => $gt->donDatLich()
                ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($ketThuc))
                ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($batDau));

            if ($trung()->whereIn('trang_thai', TrangThaiDon::giuLich())->exists()) {
                throw LoiNghiepVu::khongHopLe('thoi_gian_bat_dau', 'Khoảng nghỉ trùng với ca đã được xác nhận.');
            }

            $lichNghi = $gt->lichNghi()->create([
                'thoi_gian_bat_dau' => BusinessTime::toDb($batDau),
                'thoi_gian_ket_thuc' => BusinessTime::toDb($ketThuc),
                'ly_do' => $lyDo,
                'ca_ngay' => $caNgay,
            ]);

            $tuChoi = [];
            $trung()->where('trang_thai', TrangThaiDon::PENDING)->with('phuHuynh')->lockForUpdate()->get()
                ->each(function (DonDatLich $don) use (&$tuChoi) {
                    $this->trangThai->tuChoiTuDong($don, self::LY_DO_TU_CHOI);
                    $this->thongBao->gui(
                        $don->phuHuynh->nguoi_dung_id,
                        'YEU_CAU_TU_DONG_TU_CHOI',
                        'Yêu cầu đặt lịch đã bị từ chối',
                        "Yêu cầu #{$don->id} lúc ".BusinessTime::toLocal($don->thoi_gian_bat_dau)->format('H:i d/m/Y')
                            .' đã tự động bị từ chối vì người giữ trẻ báo nghỉ khung giờ này. Bạn có thể chọn giờ khác hoặc người khác.',
                        $don->id,
                    );
                    $tuChoi[] = $don->id;
                });

            return [$lichNghi, $tuChoi];
        });
    }

    public function xoa(LichNghiDotXuat $lichNghi): void
    {
        $lichNghi->delete();
    }
}
