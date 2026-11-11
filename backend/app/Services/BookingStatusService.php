<?php

namespace App\Services;

use App\Enums\BenHuy;
use App\Enums\LoaiTacNhan;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Enums\TrangThaiTamGiu;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Máy trạng thái đơn (03 §8.6). Mọi lần đổi don_dat_lich.trang_thai PHẢI đi qua đây:
 * khóa dòng, kiểm tra lại trạng thái sau khi khóa, ghi lich_su_trang_thai_don, thông báo bên còn lại.
 *
 * Đợt 3a: tạo, chấp nhận/từ chối (đơn lẻ & chuỗi), hủy khi CHƯA có tiền, hết hạn phản hồi/thanh toán.
 * Đợt 3b (09): hủy có phí, thanh toán → CONFIRMED, bắt đầu/kết thúc ca, giải ngân, khiếu nại.
 */
class BookingStatusService
{
    public const LY_DO_TRUNG_GIO = 'Khung giờ đã được nhận cho yêu cầu khác.';

    public const LY_DO_TRUNG_KHI_CHAP_NHAN = 'Trùng lịch tại thời điểm chấp nhận.';

    public const LY_DO_HET_HAN_PHAN_HOI = 'Người giữ trẻ chưa phản hồi kịp.';

    public const LY_DO_QUA_HAN_THANH_TOAN = 'Hệ thống tự hủy: quá hạn thanh toán.';

    public function __construct(
        private readonly BookingAvailability $kiemTra,
        private readonly NotificationService $thongBao,
        private readonly BookingHistory $lichSu,
        private readonly PaymentService $thanhToan,
        private readonly EscrowService $escrow,
    ) {}

    // =========================================================================
    // Ghi chuyển trạng thái (dùng chung)
    // =========================================================================

    /** Giữ cho nơi gọi cũ; dùng BookingHistory::chuyen. */
    public function ghiChuyenTrangThai(DonDatLich $don, TrangThaiDon $moi, LoaiTacNhan $tacNhan, ?int $nguoiDungId = null, ?int $adminId = null, ?string $lyDo = null, array $capNhatThem = []): DonDatLich
    {
        return $this->lichSu->chuyen($don, $moi, $tacNhan, $nguoiDungId, $adminId, $lyDo, $capNhatThem);
    }

    /** Hệ thống từ chối đơn PENDING (người giữ trẻ báo nghỉ / khung giờ đã nhận cho người khác). */
    public function tuChoiTuDong(DonDatLich $don, string $lyDo): DonDatLich
    {
        $this->lichSu->chuyen($don, TrangThaiDon::REJECTED, LoaiTacNhan::SYSTEM, lyDo: $lyDo, capNhatThem: [
            'ly_do_tu_choi' => $lyDo,
        ]);

        return $don;
    }

    // =========================================================================
    // Người giữ trẻ chấp nhận / từ chối đơn lẻ
    // =========================================================================

    public function chapNhan(DonDatLich $don, NguoiDung $nguoiGiuTre): DonDatLich
    {
        return $this->batTrungLich(fn () => DB::transaction(function () use ($don, $nguoiGiuTre) {
            $gt = NguoiGiuTre::whereKey($don->nguoi_giu_tre_id)->lockForUpdate()->with('lichLamViec')->firstOrFail();
            $don = $this->khoa($don);

            $this->kiemTraLaDonLe($don);
            $this->kiemTraCoTheChapNhan($don);

            $loi = $this->kiemTra->kiemTra($gt, $this->batDau($don), $this->ketThuc($don), ['bo_qua_don_id' => $don->id], [11]);
            if ($loi) {
                throw $loi;
            }

            $this->lichSu->chuyen($don, TrangThaiDon::ACCEPTED, LoaiTacNhan::USER, $nguoiGiuTre->id, capNhatThem: [
                'thoi_diem_chap_nhan' => now(),
                ...$this->hanThanhToanDonLe($don),
            ]);
            $this->thanhToan->taoYeuCauKhoanDau($don);
            $this->tuChoiCacYeuCauTrungGio($don);

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_DA_NHAN', 'Người giữ trẻ đã nhận yêu cầu của bạn',
                "Yêu cầu #{$don->id} đã được chấp nhận. Vui lòng thanh toán trước "
                    .BusinessTime::toLocal($don->han_thanh_toan_coc)->format('H:i d/m/Y').' để giữ chỗ.',
                $don->id);

            return $don;
        }));
    }

    public function tuChoi(DonDatLich $don, NguoiDung $nguoiGiuTre, ?string $lyDo): DonDatLich
    {
        return DB::transaction(function () use ($don, $nguoiGiuTre, $lyDo) {
            $don = $this->khoa($don);
            $this->kiemTraLaDonLe($don);

            if ($don->trang_thai !== TrangThaiDon::PENDING) {
                throw LoiNghiepVu::xungDot('Yêu cầu đặt lịch đã được xử lý trước đó.', 'DON_DA_XU_LY');
            }

            $lyDo = trim((string) $lyDo) ?: 'Người giữ trẻ từ chối yêu cầu.';
            $this->lichSu->chuyen($don, TrangThaiDon::REJECTED, LoaiTacNhan::USER, $nguoiGiuTre->id, lyDo: $lyDo, capNhatThem: [
                'ly_do_tu_choi' => $lyDo,
            ]);

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_BI_TU_CHOI', 'Yêu cầu đặt lịch bị từ chối',
                "Yêu cầu #{$don->id} đã bị từ chối. Lý do: {$lyDo}", $don->id);

            return $don;
        });
    }

    // =========================================================================
    // Hệ thống: hết hạn phản hồi / quá hạn đợt của chuỗi (bookings:expire-unpaid)
    // Hủy có tiền (phụ huynh / người giữ trẻ / quá hạn đơn lẻ): CancellationService.
    // =========================================================================

    /** PENDING quá hạn phản hồi → CANCELLED. Trả false nếu đơn đã được xử lý trước đó. */
    public function huyHetHanPhanHoi(DonDatLich $don): bool
    {
        return DB::transaction(function () use ($don) {
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::PENDING || $don->han_phan_hoi->isFuture()) {
                return false;
            }

            $this->lichSu->chuyen($don, TrangThaiDon::CANCELLED, LoaiTacNhan::SYSTEM, lyDo: self::LY_DO_HET_HAN_PHAN_HOI, capNhatThem: [
                'ly_do_huy' => self::LY_DO_HET_HAN_PHAN_HOI, 'ben_huy' => BenHuy::SYSTEM,
            ]);
            $this->dongChuoiNeuHetBuoiCho($don);

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_DA_HUY', 'Yêu cầu đặt lịch đã hết hạn',
                "Yêu cầu #{$don->id}: người giữ trẻ chưa phản hồi kịp nên yêu cầu đã tự hủy. Bạn có thể chọn người khác phù hợp lịch.",
                $don->id);

            return true;
        });
    }

    /**
     * Buổi của chuỗi quá hạn đợt k → hủy mọi buổi chưa trả của đợt k và các đợt sau (không phí),
     * hoàn phần đã trả một phần cho đợt (chưa phân bổ) về ví, chuỗi → DA_DUNG (09 §7).
     *
     * @return int số buổi đã hủy
     */
    public function huyQuaHanDotChuoi(DonDatLich $don): int
    {
        return DB::transaction(function () use ($don) {
            $chuoi = LichDinhKy::whereKey($don->lich_dinh_ky_id)->lockForUpdate()->firstOrFail();
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::ACCEPTED || $don->so_tien_da_tra > 0 || $don->han_thanh_toan_coc?->isFuture()) {
                return 0;
            }

            $cacBuoi = $chuoi->buoi()
                ->where('dot_thanh_toan', '>=', $don->dot_thanh_toan)
                ->whereIn('trang_thai', [TrangThaiDon::PENDING, TrangThaiDon::ACCEPTED])
                ->where('so_tien_da_tra', 0)
                ->lockForUpdate()
                ->get();

            foreach ($cacBuoi->pluck('dot_thanh_toan')->unique() as $dot) {
                $this->thanhToan->huyDot($chuoi, (int) $dot);
            }
            foreach ($cacBuoi as $d) {
                $this->lichSu->chuyen($d, TrangThaiDon::CANCELLED, LoaiTacNhan::SYSTEM, lyDo: self::LY_DO_QUA_HAN_THANH_TOAN, capNhatThem: [
                    'ly_do_huy' => self::LY_DO_QUA_HAN_THANH_TOAN, 'ben_huy' => BenHuy::SYSTEM, 'phi_huy' => 0, 'so_tien_hoan' => 0,
                ]);
            }
            $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_DUNG, 'ly_do' => self::LY_DO_QUA_HAN_THANH_TOAN])->save();

            foreach ([$don->phuHuynh->nguoi_dung_id, $don->nguoiGiuTre->nguoi_dung_id] as $nguoiNhan) {
                $this->thongBao->gui($nguoiNhan, 'DON_DA_HUY', 'Lịch định kỳ đã dừng do quá hạn thanh toán',
                    "Lịch định kỳ #DK{$chuoi->id}: đợt {$don->dot_thanh_toan} quá hạn thanh toán nên {$cacBuoi->count()} buổi còn lại đã bị hủy.",
                    $don->id, ['lich_dinh_ky_id' => $chuoi->id]);
            }

            return $cacBuoi->count();
        });
    }

    // =========================================================================
    // Ca làm: bắt đầu → kết thúc → hoàn tất (03 §8.6, 09 §3)
    // =========================================================================

    /** CONFIRMED → IN_PROGRESS: bắt buộc escrow đủ 100%, từ 30 phút trước giờ bắt đầu đến giờ kết thúc. */
    public function batDauCa(DonDatLich $don, NguoiDung $nguoiGiuTre): DonDatLich
    {
        return DB::transaction(function () use ($don, $nguoiGiuTre) {
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::CONFIRMED) {
                throw LoiNghiepVu::xungDot('Chỉ bắt đầu được ca đã giữ chỗ.', 'TRANG_THAI_KHONG_HOP_LE');
            }
            if ($don->trang_thai_tam_giu !== TrangThaiTamGiu::DA_THANH_TOAN_DU) {
                throw LoiNghiepVu::xungDot('Phụ huynh chưa hoàn tất thanh toán.', 'CHUA_THANH_TOAN_DU');
            }
            if (now()->lt($don->thoi_gian_bat_dau->copy()->subMinutes(30))) {
                throw LoiNghiepVu::xungDot('Chỉ có thể bắt đầu ca từ 30 phút trước giờ bắt đầu.', 'CHUA_DEN_GIO');
            }
            if (now()->gte($don->thoi_gian_ket_thuc)) {
                throw LoiNghiepVu::xungDot('Ca làm đã qua giờ kết thúc.', 'DA_QUA_GIO');
            }

            $this->lichSu->chuyen($don, TrangThaiDon::IN_PROGRESS, LoaiTacNhan::USER, $nguoiGiuTre->id, capNhatThem: [
                'thoi_diem_bat_dau_thuc_te' => now(),
            ]);
            $this->ghiNhatKy($don, $nguoiGiuTre, 'BAT_DAU_CA', 'Bắt đầu ca làm.');

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'CA_BAT_DAU', 'Ca làm đã bắt đầu',
                "Người giữ trẻ đã bắt đầu ca #{$don->id} lúc ".BusinessTime::now()->format('H:i').'.', $don->id);

            return $don;
        });
    }

    /** IN_PROGRESS → WAITING_PARENT_CONFIRMATION; escrow → CHO_GIAI_NGAN; mở thời gian khiếu nại 24 giờ. */
    public function ketThucCa(DonDatLich $don, NguoiDung $nguoiGiuTre, ?string $tomTat): DonDatLich
    {
        return DB::transaction(function () use ($don, $nguoiGiuTre, $tomTat) {
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::IN_PROGRESS) {
                throw LoiNghiepVu::xungDot('Ca làm chưa bắt đầu hoặc đã kết thúc.', 'TRANG_THAI_KHONG_HOP_LE');
            }

            $this->lichSu->chuyen($don, TrangThaiDon::WAITING_PARENT_CONFIRMATION, LoaiTacNhan::USER, $nguoiGiuTre->id, capNhatThem: [
                'thoi_diem_ket_thuc_thuc_te' => now(),
                'trang_thai_tam_giu' => TrangThaiTamGiu::CHO_GIAI_NGAN,
            ]);
            $this->ghiNhatKy($don, $nguoiGiuTre, 'KET_THUC_CA', trim((string) $tomTat) ?: 'Kết thúc ca làm.');

            $gio = (int) config('carenest.escrow.complaint_hours', 24);
            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'CA_KET_THUC', 'Ca làm đã kết thúc',
                "Ca #{$don->id} đã kết thúc. Vui lòng xác nhận hoàn tất hoặc báo cáo sự cố trong {$gio} giờ; sau thời gian này CareNest sẽ tự chuyển tiền cho người giữ trẻ.",
                $don->id);

            return $don;
        });
    }

    /** Phụ huynh "Xác nhận hoàn tất" → COMPLETED + giải ngân ngay (09 §3.1). */
    public function xacNhanHoanTat(DonDatLich $don, NguoiDung $phuHuynh): DonDatLich
    {
        return DB::transaction(function () use ($don, $phuHuynh) {
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::WAITING_PARENT_CONFIRMATION) {
                throw LoiNghiepVu::xungDot('Ca làm chưa ở bước chờ xác nhận hoàn tất.', 'TRANG_THAI_KHONG_HOP_LE');
            }

            $this->hoanTat($don, LoaiTacNhan::USER, $phuHuynh->id, 'Phụ huynh xác nhận hoàn tất.');

            return $don;
        });
    }

    /** Hết thời gian khiếu nại mà phụ huynh không phản hồi → COMPLETED (SYSTEM) + giải ngân. */
    public function tuHoanTat(DonDatLich $don): bool
    {
        return DB::transaction(function () use ($don) {
            $don = $this->khoa($don);
            $gio = (int) config('carenest.escrow.complaint_hours', 24);
            if ($don->trang_thai !== TrangThaiDon::WAITING_PARENT_CONFIRMATION
                || ! $don->thoi_diem_ket_thuc_thuc_te
                || $don->thoi_diem_ket_thuc_thuc_te->copy()->addHours($gio)->isFuture()) {
                return false;
            }

            $this->hoanTat($don, LoaiTacNhan::SYSTEM, null, "Hết {$gio} giờ khiếu nại, hệ thống tự xác nhận hoàn tất.");

            return true;
        });
    }

    /**
     * Admin quyết định khiếu nại "giải ngân toàn bộ / một phần": DISPUTED → COMPLETED (ADMIN) + giải ngân (09 §8).
     * Gọi trong transaction với đơn đã khóa.
     */
    public function hoanTatDoKhieuNai(DonDatLich $don, int $adminId, string $lyDo, int $hoanChoPhuHuynh = 0): void
    {
        $this->lichSu->chuyen($don, TrangThaiDon::COMPLETED, LoaiTacNhan::ADMIN, adminId: $adminId, lyDo: $lyDo, capNhatThem: [
            'thoi_diem_xac_nhan_hoan_tat' => now(),
        ]);
        $this->escrow->giaiNgan($don, $hoanChoPhuHuynh);
        $this->dongChuoiNeuHoanThanh($don);
    }

    /** nguoi_dung_id (người ghi) không mass-assign được — luôn lấy từ người đang thao tác. */
    private function ghiNhatKy(DonDatLich $don, NguoiDung $nguoiGhi, string $loai, string $noiDung): void
    {
        $don->nhatKy()->make(['loai_nhat_ky' => $loai, 'noi_dung' => $noiDung, 'thoi_diem' => now()])
            ->forceFill(['nguoi_dung_id' => $nguoiGhi->id])
            ->save();
    }

    private function hoanTat(DonDatLich $don, LoaiTacNhan $tacNhan, ?int $nguoiDungId, string $lyDo): void
    {
        $this->lichSu->chuyen($don, TrangThaiDon::COMPLETED, $tacNhan, $nguoiDungId, lyDo: $lyDo, capNhatThem: [
            'phu_huynh_xac_nhan_hoan_tat' => $tacNhan === LoaiTacNhan::USER,
            'thoi_diem_xac_nhan_hoan_tat' => now(),
        ]);
        $this->escrow->giaiNgan($don);
        $this->dongChuoiNeuHoanThanh($don);
    }

    // =========================================================================
    // Lịch định kỳ: chấp nhận / từ chối cả chuỗi (03 §8.3)
    // =========================================================================

    /** @return array{0: LichDinhKy, 1: list<array{ngay:string, ly_do:string}>} */
    public function chapNhanChuoi(LichDinhKy $chuoi, NguoiDung $nguoiGiuTre): array
    {
        return $this->batTrungLich(fn () => DB::transaction(function () use ($chuoi, $nguoiGiuTre) {
            $gt = NguoiGiuTre::whereKey($chuoi->nguoi_giu_tre_id)->lockForUpdate()->with('lichLamViec')->firstOrFail();
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->firstOrFail();

            if ($chuoi->trang_thai !== TrangThaiLichDinhKy::CHO_XAC_NHAN) {
                throw LoiNghiepVu::xungDot('Lịch định kỳ đã được xử lý trước đó.', 'CHUOI_DA_XU_LY');
            }

            $cacBuoi = $chuoi->buoi()->where('trang_thai', TrangThaiDon::PENDING)->lockForUpdate()->get();
            if ($cacBuoi->isEmpty() || $cacBuoi->first()->han_phan_hoi->isPast()) {
                throw LoiNghiepVu::xungDot('Yêu cầu đã hết hạn và sẽ được hệ thống tự hủy.', 'DON_HET_HAN');
            }

            $biLoai = [];
            $daNhan = collect();
            foreach ($cacBuoi as $buoi) {
                $loi = $this->batDau($buoi)->isPast()
                    ? true
                    : $this->kiemTra->kiemTra($gt, $this->batDau($buoi), $this->ketThuc($buoi), ['bo_qua_don_id' => $buoi->id], [9, 10, 11]);

                if ($loi) {
                    $this->tuChoiTuDong($buoi, self::LY_DO_TRUNG_KHI_CHAP_NHAN);
                    $biLoai[] = ['ngay' => $this->batDau($buoi)->toDateString(), 'ly_do' => self::LY_DO_TRUNG_KHI_CHAP_NHAN];

                    continue;
                }
                $daNhan->push($buoi);
            }

            // Hạn từng đợt: đợt 1 = min(chấp nhận + 24 giờ, buổi đầu − 2 giờ); đợt k ≥ 2 = buổi đầu của đợt − 48 giờ (09 §7).
            $buoiDauCuaDot = $daNhan->groupBy('dot_thanh_toan')->map(fn ($ds) => $this->batDau($ds->sortBy('so_thu_tu_buoi')->first()));
            foreach ($daNhan as $buoi) {
                $dauDot = $buoiDauCuaDot[$buoi->dot_thanh_toan];
                $han = $buoi->dot_thanh_toan === $daNhan->min('dot_thanh_toan')
                    ? $this->hanKhoanDau($dauDot)
                    : $dauDot->subHours(48);

                $this->lichSu->chuyen($buoi, TrangThaiDon::ACCEPTED, LoaiTacNhan::USER, $nguoiGiuTre->id, capNhatThem: [
                    'thoi_diem_chap_nhan' => now(),
                    'han_thanh_toan_coc' => BusinessTime::toDb($han),
                    'han_thanh_toan_con_lai' => null,
                ]);
                $this->tuChoiCacYeuCauTrungGio($buoi);
            }

            $chuoi->forceFill($daNhan->isEmpty()
                ? ['trang_thai' => TrangThaiLichDinhKy::DA_TU_CHOI, 'ly_do' => self::LY_DO_TRUNG_KHI_CHAP_NHAN]
                : ['trang_thai' => TrangThaiLichDinhKy::DANG_HIEU_LUC])->save();
            if ($daNhan->isNotEmpty()) {
                $this->thanhToan->taoYeuCauDot($chuoi, (int) $daNhan->min('dot_thanh_toan'));
            }

            $this->thongBao->gui($chuoi->phuHuynh->nguoi_dung_id, $daNhan->isEmpty() ? 'DINH_KY_BI_TU_CHOI' : 'DINH_KY_DA_NHAN',
                $daNhan->isEmpty() ? 'Lịch định kỳ không thể nhận' : 'Lịch định kỳ đã được chấp nhận',
                $daNhan->isEmpty()
                    ? "Lịch định kỳ #DK{$chuoi->id}: tất cả các buổi đã bị trùng lịch."
                    : "Lịch định kỳ #DK{$chuoi->id}: {$daNhan->count()} buổi đã được nhận"
                        .($biLoai ? ', '.count($biLoai).' buổi bị loại do trùng lịch' : '').'. Vui lòng thanh toán đợt 1 để giữ chỗ.',
                $daNhan->first()?->id, ['lich_dinh_ky_id' => $chuoi->id]);

            return [$chuoi, $biLoai];
        }));
    }

    public function tuChoiChuoi(LichDinhKy $chuoi, NguoiDung $nguoiGiuTre, ?string $lyDo): LichDinhKy
    {
        return DB::transaction(function () use ($chuoi, $nguoiGiuTre, $lyDo) {
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->firstOrFail();
            if ($chuoi->trang_thai !== TrangThaiLichDinhKy::CHO_XAC_NHAN) {
                throw LoiNghiepVu::xungDot('Lịch định kỳ đã được xử lý trước đó.', 'CHUOI_DA_XU_LY');
            }

            $lyDo = trim((string) $lyDo) ?: 'Người giữ trẻ từ chối yêu cầu.';
            $chuoi->buoi()->where('trang_thai', TrangThaiDon::PENDING)->lockForUpdate()->get()
                ->each(fn (DonDatLich $buoi) => $this->lichSu->chuyen($buoi, TrangThaiDon::REJECTED, LoaiTacNhan::USER, $nguoiGiuTre->id, lyDo: $lyDo, capNhatThem: [
                    'ly_do_tu_choi' => $lyDo,
                ]));
            $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_TU_CHOI, 'ly_do' => $lyDo])->save();

            $this->thongBao->gui($chuoi->phuHuynh->nguoi_dung_id, 'DINH_KY_BI_TU_CHOI', 'Lịch định kỳ bị từ chối',
                "Lịch định kỳ #DK{$chuoi->id} đã bị từ chối. Lý do: {$lyDo}", null, ['lich_dinh_ky_id' => $chuoi->id]);

            return $chuoi;
        });
    }

    // =========================================================================
    // Hành động được phép (`can[]` trong chi tiết đơn)
    // =========================================================================

    /** @return list<string> */
    public function hanhDongDuocPhep(DonDatLich $don, NguoiDung $nguoiXem): array
    {
        $now = now();
        $batDau = $don->thoi_gian_bat_dau;
        $sauGioBatDau30 = $now->gte($batDau->copy()->addMinutes((int) config('carenest.booking.no_show_report_after_minutes', 30)));
        $laChuoi = $don->lich_dinh_ky_id !== null;
        $daTraDu = $don->so_tien_da_tra >= $don->tong_tien;

        $can = [];
        if ($nguoiXem->laPhuHuynh()) {
            $can = match ($don->trang_thai) {
                TrangThaiDon::PENDING => ['cancel'],
                TrangThaiDon::ACCEPTED => [...($laChuoi ? [] : ['pay']), 'cancel'],
                TrangThaiDon::CONFIRMED => [
                    ...(! $daTraDu && ! $laChuoi ? ['pay'] : []),
                    'cancel',
                    ...($sauGioBatDau30 ? ['report-no-show'] : []),
                ],
                TrangThaiDon::IN_PROGRESS => ['dispute'], // chỉ loại AN_TOAN (khẩn cấp) — 09 §8
                TrangThaiDon::WAITING_PARENT_CONFIRMATION => ['confirm-completion', 'dispute'],
                TrangThaiDon::COMPLETED => $this->coTheDanhGia($don) ? ['review'] : [],
                default => [],
            };
        } elseif ($nguoiXem->laNguoiGiuTre()) {
            $trongGioBatDau = $now->gte($batDau->copy()->subMinutes(30)) && $now->lt($don->thoi_gian_ket_thuc);
            $can = match ($don->trang_thai) {
                TrangThaiDon::PENDING => $laChuoi ? [] : ['accept', 'reject'],
                TrangThaiDon::ACCEPTED => ['caregiver-cancel'],
                TrangThaiDon::CONFIRMED => [
                    ...($daTraDu && $trongGioBatDau ? ['start'] : []),
                    'caregiver-cancel',
                    ...($sauGioBatDau30 ? ['report-no-show'] : []),
                ],
                TrangThaiDon::IN_PROGRESS => ['finish', 'dispute', ...($sauGioBatDau30 ? ['report-no-show'] : [])],
                TrangThaiDon::WAITING_PARENT_CONFIRMATION => ['dispute'],
                default => [],
            };
        }

        return $can;
    }

    /** Đơn lẻ COMPLETED, chưa đánh giá, còn hạn (03 §11). Buổi của chuỗi đánh giá ở cấp chuỗi. */
    private function coTheDanhGia(DonDatLich $don): bool
    {
        $ketThuc = $don->thoi_diem_xac_nhan_hoan_tat ?? $don->thoi_gian_ket_thuc;

        return $don->lich_dinh_ky_id === null
            && $ketThuc->copy()->addDays(ReviewService::NGAY_HAN_DANH_GIA)->isFuture()
            && ! ($don->relationLoaded('danhGia') ? $don->danhGia->isNotEmpty() : $don->danhGia()->exists());
    }

    // =========================================================================
    // Hỗ trợ
    // =========================================================================

    private function khoa(DonDatLich $don): DonDatLich
    {
        return BookingHistory::khoa($don);
    }

    private function kiemTraLaDonLe(DonDatLich $don): void
    {
        if ($don->lich_dinh_ky_id !== null) {
            throw LoiNghiepVu::xungDot('Vui lòng xử lý ở cấp lịch định kỳ.', 'XU_LY_THEO_CHUOI');
        }
    }

    private function kiemTraCoTheChapNhan(DonDatLich $don): void
    {
        if ($don->trang_thai !== TrangThaiDon::PENDING) {
            throw LoiNghiepVu::xungDot('Yêu cầu đặt lịch đã được xử lý trước đó.', 'DON_DA_XU_LY');
        }
        if ($don->han_phan_hoi->isPast()) {
            throw LoiNghiepVu::xungDot('Yêu cầu đã hết hạn và sẽ được hệ thống tự hủy.', 'DON_HET_HAN');
        }
        if ($don->thoi_gian_bat_dau->isPast()) {
            throw LoiNghiepVu::xungDot('Ca làm này đã qua thời gian bắt đầu, không thể chấp nhận.', 'DA_QUA_GIO_BAT_DAU');
        }
    }

    /** 09 §2.1: khoản đầu = min(chấp nhận + 24 giờ, bắt đầu − 2 giờ); COC: phần còn lại = bắt đầu − 2 giờ. */
    private function hanThanhToanDonLe(DonDatLich $don): array
    {
        $batDau = $this->batDau($don);

        return [
            'han_thanh_toan_coc' => BusinessTime::toDb($this->hanKhoanDau($batDau)),
            'han_thanh_toan_con_lai' => $don->phuong_thuc_thanh_toan === PhuongThucThanhToan::COC
                ? BusinessTime::toDb($batDau->subHours((int) config('carenest.booking.balance_due_hours', 2)))
                : null,
        ];
    }

    private function hanKhoanDau(CarbonImmutable $batDau): CarbonImmutable
    {
        return BusinessTime::now()->addHours((int) config('carenest.booking.deposit_deadline_hours', 24))
            ->min($batDau->subHours((int) config('carenest.booking.balance_due_hours', 2)));
    }

    /**
     * Khi một đơn vào ACCEPTED: mọi PENDING khác của người giữ trẻ GIAO GIỜ → REJECTED (SYSTEM).
     * Buổi thuộc chuỗi đang chờ chỉ bị loại buổi đó, chuỗi giữ nguyên (03 §8.6).
     *
     * @return list<int>
     */
    private function tuChoiCacYeuCauTrungGio(DonDatLich $don): array
    {
        $trung = DonDatLich::query()
            ->where('nguoi_giu_tre_id', $don->nguoi_giu_tre_id)
            ->whereKeyNot($don->id)
            ->where('trang_thai', TrangThaiDon::PENDING)
            ->when($don->lich_dinh_ky_id, fn ($q) => $q->where(fn ($w) => $w
                ->whereNull('lich_dinh_ky_id')->orWhere('lich_dinh_ky_id', '!=', $don->lich_dinh_ky_id)))
            ->where('thoi_gian_bat_dau', '<', $don->thoi_gian_ket_thuc)
            ->where('thoi_gian_ket_thuc', '>', $don->thoi_gian_bat_dau)
            ->with('phuHuynh')
            ->lockForUpdate()
            ->get();

        foreach ($trung as $d) {
            $this->tuChoiTuDong($d, self::LY_DO_TRUNG_GIO);
            $this->thongBao->gui($d->phuHuynh->nguoi_dung_id, 'YEU_CAU_TU_DONG_TU_CHOI', 'Yêu cầu đặt lịch đã bị từ chối',
                "Yêu cầu #{$d->id} đã tự động bị từ chối vì khung giờ đã được nhận cho yêu cầu khác. Bạn có thể chọn giờ khác hoặc người khác.",
                $d->id);
        }

        return $trung->pluck('id')->all();
    }

    /** Chuỗi đang chờ mà không còn buổi PENDING nào → DA_HUY. */
    private function dongChuoiNeuHetBuoiCho(DonDatLich $don): void
    {
        if (! $don->lich_dinh_ky_id) {
            return;
        }

        $chuoi = LichDinhKy::whereKey($don->lich_dinh_ky_id)->lockForUpdate()->first();
        if ($chuoi?->trang_thai === TrangThaiLichDinhKy::CHO_XAC_NHAN
            && ! $chuoi->buoi()->where('trang_thai', TrangThaiDon::PENDING)->exists()) {
            $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_HUY, 'ly_do' => self::LY_DO_HET_HAN_PHAN_HOI])->save();
        }
    }

    /** Chuỗi → HOAN_THANH khi mọi buổi đã kết thúc và có ≥ 1 COMPLETED (03 §8.3). */
    private function dongChuoiNeuHoanThanh(DonDatLich $don): void
    {
        if (! $don->lich_dinh_ky_id) {
            return;
        }

        $chuoi = LichDinhKy::whereKey($don->lich_dinh_ky_id)->lockForUpdate()->first();
        $conDangChay = $chuoi?->buoi()->whereNotIn('trang_thai', [TrangThaiDon::COMPLETED, TrangThaiDon::CANCELLED, TrangThaiDon::REJECTED])->exists();

        if ($chuoi?->trang_thai === TrangThaiLichDinhKy::DANG_HIEU_LUC && ! $conDangChay) {
            $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::HOAN_THANH])->save();
        }
    }

    /** Vi phạm ràng buộc EXCLUDE (SQLSTATE 23P01) → 409 (03 §8.6). */
    private function batTrungLich(callable $viec): mixed
    {
        try {
            return $viec();
        } catch (QueryException $e) {
            if ($e->getCode() === '23P01') {
                throw LoiNghiepVu::xungDot('Khung giờ này đã bị trùng với ca đã xác nhận.', 'TRUNG_CA_DA_NHAN');
            }

            throw $e;
        }
    }

    private function batDau(DonDatLich $don): CarbonImmutable
    {
        return BusinessTime::toLocal($don->thoi_gian_bat_dau);
    }

    private function ketThuc(DonDatLich $don): CarbonImmutable
    {
        return BusinessTime::toLocal($don->thoi_gian_ket_thuc);
    }
}
