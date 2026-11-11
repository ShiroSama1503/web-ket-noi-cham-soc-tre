<?php

namespace App\Services;

use App\Enums\BenHuy;
use App\Enums\LoaiTacNhan;
use App\Enums\NoiNhanHoanTien;
use App\Enums\PhuongThucThanhToan;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Enums\TrangThaiTamGiu;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Hủy lịch & hoàn tiền (09 §5). Phí tính trên tong_tien, KHÔNG vượt số đã trả:
 *   A: PENDING → 0 · B: còn ≥ 24h → 0 · C: còn 4–24h → 15% · D: còn < 4h / quá hạn phần còn lại / vắng mặt → 30%.
 * Người giữ trẻ / admin / hệ thống (sự cố) hủy → hoàn 100%.
 */
class CancellationService
{
    private const DUOC_HUY = [TrangThaiDon::PENDING, TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED];

    public const LY_DO_QUA_HAN_CON_LAI = 'Hệ thống tự hủy: quá hạn thanh toán phần còn lại.';

    public function __construct(
        private readonly BookingHistory $lichSu,
        private readonly PaymentService $thanhToan,
        private readonly EscrowService $escrow,
        private readonly NotificationService $thongBao,
        private readonly PaymentSettingsService $settings,
    ) {}

    // =========================================================================
    // Tính phí
    // =========================================================================

    /** @return array{bac:string, phan_tram:float, phi_huy:int, so_tien_hoan:int, gio_con_lai:float} */
    public function tinhPhi(DonDatLich $don, ?CarbonInterface $luc = null, ?string $epBac = null): array
    {
        $luc ??= now();
        $c = $this->settings->hienTai();
        $gioConLai = ($don->thoi_gian_bat_dau->getTimestamp() - $luc->getTimestamp()) / 3600;
        $gioMienPhi = $don->gio_mien_phi_huy_snapshot ?? $c['cancel_free_hours'];
        $gioHuyMuon = $don->gio_huy_muon_snapshot ?? $c['cancel_late_hours'];
        $tyLeHuyMuon = $don->ty_le_phi_huy_muon_snapshot ?? $c['cancel_late_percent'];
        $tyLeHuySatGio = $don->ty_le_phi_huy_sat_gio_snapshot ?? $c['cancel_very_late_percent'];

        $bac = $epBac ?? match (true) {
            $don->trang_thai === TrangThaiDon::PENDING => 'A',
            $gioConLai >= $gioMienPhi => 'B',
            $gioConLai >= $gioHuyMuon => 'C',
            default => 'D',
        };
        $phanTram = (float) match ($bac) {
            'C' => $tyLeHuyMuon,
            'D' => $tyLeHuySatGio,
            default => 0,
        };

        $phi = min((int) round($don->tong_tien * $phanTram / 100), $don->so_tien_da_tra);

        return [
            'bac' => $bac,
            'phan_tram' => $phanTram,
            'phi_huy' => $phi,
            'so_tien_hoan' => $don->so_tien_da_tra - $phi,
            'gio_con_lai' => round($gioConLai, 1),
        ];
    }

    /** GET /bookings/{id}/cancel-preview — 09 §5.4. */
    public function xemTruoc(DonDatLich $don, NguoiDung $nguoiXem): array
    {
        $this->kiemTraDuocHuy($don);
        $noiNhan = $don->phuHuynh->noi_nhan_hoan_tien;
        $gioTruoc = $this->moTaThoiGian($don);

        if ($nguoiXem->laNguoiGiuTre()) {
            $viPham = $don->trang_thai !== TrangThaiDon::PENDING && $this->gioConLai($don) < $this->gioMienPhi($don);

            return [
                'bac' => null,
                'phi_huy' => 0,
                'so_tien_hoan' => $don->so_tien_da_tra,
                'noi_nhan_hoan_tien' => $noiNhan->value,
                'canh_bao_vi_pham' => $viPham,
                'giai_thich' => 'Phụ huynh sẽ được hoàn 100% số tiền đã thanh toán ('.PaymentService::tien($don->so_tien_da_tra).').'
                    .($viPham ? ' Bạn hủy trước giờ bắt đầu dưới 24 giờ — lần hủy này sẽ được ghi nhận là vi phạm.' : ''),
            ];
        }

        $p = $this->tinhPhi($don);
        $noiNhanText = $noiNhan === NoiNhanHoanTien::VI ? 'vào ví CareNest' : 'về tài khoản ngân hàng (1–3 ngày làm việc)';

        return [
            'bac' => $p['bac'],
            'phi_huy' => $p['phi_huy'],
            'so_tien_hoan' => $p['so_tien_hoan'],
            'noi_nhan_hoan_tien' => $noiNhan->value,
            'giai_thich' => match (true) {
                $don->so_tien_da_tra === 0 => "Bạn hủy {$gioTruoc}. Bạn chưa thanh toán nên không mất phí.",
                $p['phi_huy'] === 0 => "Bạn hủy {$gioTruoc}. Không mất phí. Bạn được hoàn ".PaymentService::tien($p['so_tien_hoan'])." {$noiNhanText}.",
                default => "Bạn hủy {$gioTruoc}. Phí hủy ".PaymentService::tien($p['phi_huy'])." ({$p['phan_tram']}%) được chuyển cho người giữ trẻ để bù thời gian. "
                    .'Bạn được hoàn '.PaymentService::tien($p['so_tien_hoan'])." {$noiNhanText}.",
            },
        ];
    }

    // =========================================================================
    // Các kiểu hủy
    // =========================================================================

    /** PATCH /bookings/{id}/cancel (phụ huynh) — phí theo bậc, nơi nhận hoàn có thể chọn lại cho lần này. */
    public function huyBoiPhuHuynh(DonDatLich $don, NguoiDung $phuHuynh, ?string $lyDo, ?NoiNhanHoanTien $noiNhan = null): DonDatLich
    {
        return DB::transaction(function () use ($don, $phuHuynh, $lyDo, $noiNhan) {
            $don = BookingHistory::khoa($don);
            $this->kiemTraDuocHuy($don);

            $lyDo = trim((string) $lyDo) ?: 'Phụ huynh hủy lịch.';

            return $this->thucHien($don, $this->tinhPhi($don), BenHuy::PHU_HUYNH, LoaiTacNhan::USER, $lyDo,
                $noiNhan ?? $don->phuHuynh->noi_nhan_hoan_tien, nguoiDungId: $phuHuynh->id);
        });
    }

    /** PATCH /bookings/{id}/caregiver-cancel — lý do bắt buộc, hoàn 100% (09 §5.2). */
    public function huyBoiNguoiGiuTre(DonDatLich $don, NguoiDung $nguoiGiuTre, ?string $lyDo): DonDatLich
    {
        $lyDo = trim((string) $lyDo);
        if ($lyDo === '') {
            throw LoiNghiepVu::khongHopLe('reason', 'Vui lòng nhập lý do hủy ca.');
        }

        return DB::transaction(function () use ($don, $nguoiGiuTre, $lyDo) {
            $don = BookingHistory::khoa($don);
            if (! in_array($don->trang_thai, [TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED], true)) {
                throw LoiNghiepVu::xungDot('Chỉ hủy được ca đã nhận và chưa bắt đầu.', 'KHONG_THE_HUY');
            }

            // Vi phạm (< 24 giờ) được ghi vào lịch sử trạng thái để admin theo dõi.
            $ghiChu = $this->gioConLai($don) < $this->gioMienPhi($don) ? "{$lyDo} [VI_PHAM_HUY_DUOI_24H]" : $lyDo;

            return $this->thucHien($don, $this->hoanToanBo($don), BenHuy::NGUOI_GIU_TRE, LoaiTacNhan::USER, $ghiChu,
                $don->phuHuynh->noi_nhan_hoan_tien, nguoiDungId: $nguoiGiuTre->id, lyDoHienThi: $lyDo);
        });
    }

    /** Admin (SUPER_ADMIN/ADMIN) hủy đơn ACCEPTED/CONFIRMED, hoàn 100% — dùng từ Filament (06). */
    public function huyBoiAdmin(DonDatLich $don, User $admin, string $lyDo): DonDatLich
    {
        if (! $admin->coQuyen(QuyenAdmin::HUY_DON)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN');
        }
        if (trim($lyDo) === '') {
            throw LoiNghiepVu::khongHopLe('ly_do', 'Vui lòng nhập lý do hủy.');
        }

        return DB::transaction(function () use ($don, $admin, $lyDo) {
            $don = BookingHistory::khoa($don);
            if (! in_array($don->trang_thai, [TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED], true)) {
                throw LoiNghiepVu::xungDot('Chỉ hủy được đơn đã nhận và chưa bắt đầu.', 'KHONG_THE_HUY');
            }

            return $this->thucHien($don, $this->hoanToanBo($don), BenHuy::ADMIN, LoaiTacNhan::ADMIN, trim($lyDo),
                $don->phuHuynh->noi_nhan_hoan_tien, adminId: $admin->id);
        });
    }

    /**
     * ACCEPTED quá hạn khoản đầu → hủy KHÔNG phí (09 §2.1); nếu đã trả một phần bằng ví thì hoàn hết về ví.
     * CONFIRMED (COC) quá hạn phần còn lại → coi như phụ huynh hủy sát giờ: phí bậc D (09 §5.1).
     */
    public function huyQuaHanThanhToan(DonDatLich $don): bool
    {
        return DB::transaction(function () use ($don) {
            $don = BookingHistory::khoa($don);

            if ($don->trang_thai === TrangThaiDon::ACCEPTED && $don->han_thanh_toan_coc?->isPast()) {
                $this->thucHien($don, $this->hoanToanBo($don), BenHuy::SYSTEM, LoaiTacNhan::SYSTEM,
                    BookingStatusService::LY_DO_QUA_HAN_THANH_TOAN, NoiNhanHoanTien::VI);

                return true;
            }

            if ($don->trang_thai === TrangThaiDon::CONFIRMED
                && $don->phuong_thuc_thanh_toan === PhuongThucThanhToan::COC
                && $don->so_tien_da_tra < $don->tong_tien
                && $don->han_thanh_toan_con_lai?->isPast()) {
                $this->thucHien($don, $this->tinhPhi($don, epBac: 'D'), BenHuy::SYSTEM, LoaiTacNhan::SYSTEM,
                    self::LY_DO_QUA_HAN_CON_LAI, $don->phuHuynh->noi_nhan_hoan_tien);

                return true;
            }

            return false;
        });
    }

    // =========================================================================
    // Vắng mặt (03 §8.6, 09 §5.1–5.2) — gọi từ DisputeService (đã có transaction & khóa đơn)
    // =========================================================================

    /** Phụ huynh báo "Người giữ trẻ không đến": CONFIRMED → CANCELLED, hoàn 100%, ghi vi phạm. */
    public function huyDoNguoiGiuTreKhongDen(DonDatLich $don, NguoiDung $phuHuynh): DonDatLich
    {
        return $this->thucHien($don, $this->hoanToanBo($don), BenHuy::NGUOI_GIU_TRE, LoaiTacNhan::USER,
            'Người giữ trẻ không đến. [VI_PHAM_KHONG_DEN]', $don->phuHuynh->noi_nhan_hoan_tien,
            nguoiDungId: $phuHuynh->id, lyDoHienThi: 'Người giữ trẻ không đến.');
    }

    /** Người giữ trẻ báo "Phụ huynh không có mặt": CONFIRMED/IN_PROGRESS → CANCELLED, phí bậc D. */
    public function huyDoPhuHuynhVangMat(DonDatLich $don, NguoiDung $nguoiGiuTre): DonDatLich
    {
        return $this->thucHien($don, $this->tinhPhi($don, epBac: 'D'), BenHuy::PHU_HUYNH, LoaiTacNhan::USER,
            'Phụ huynh không có mặt.', $don->phuHuynh->noi_nhan_hoan_tien, nguoiDungId: $nguoiGiuTre->id);
    }

    /** Admin quyết định khiếu nại "Hoàn toàn bộ": DISPUTED → CANCELLED, hoàn 100%, escrow DA_HOAN_TIEN (09 §8). */
    public function hoanToanBoDoKhieuNai(DonDatLich $don, User $admin, string $lyDo): DonDatLich
    {
        return $this->thucHien($don, $this->hoanToanBo($don), BenHuy::ADMIN, LoaiTacNhan::ADMIN, $lyDo,
            $don->phuHuynh->noi_nhan_hoan_tien, adminId: $admin->id, tamGiuSau: TrangThaiTamGiu::DA_HOAN_TIEN);
    }

    /**
     * Hủy các buổi còn lại của chuỗi (09 §5.5): áp dụng biểu phí cho TỪNG buổi chưa diễn ra; chuỗi → DA_HUY.
     *
     * @return array{sessions: list<array{id:int, ngay:string, phi_huy:int, so_tien_hoan:int}>, tong_phi:int, tong_hoan:int}
     */
    public function huyChuoi(LichDinhKy $chuoi, ?NguoiDung $phuHuynh, ?string $lyDo, ?NoiNhanHoanTien $noiNhan = null, bool $chiXemTruoc = false): array
    {
        $chay = function () use ($chuoi, $phuHuynh, $lyDo, $noiNhan, $chiXemTruoc) {
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->firstOrFail();
            if (! in_array($chuoi->trang_thai, [TrangThaiLichDinhKy::CHO_XAC_NHAN, TrangThaiLichDinhKy::DANG_HIEU_LUC], true)) {
                throw LoiNghiepVu::xungDot('Lịch định kỳ này không còn buổi nào để hủy.', 'KHONG_THE_HUY');
            }

            $kq = ['sessions' => [], 'tong_phi' => 0, 'tong_hoan' => 0];
            $cacBuoi = $chuoi->buoi()->whereIn('trang_thai', self::DUOC_HUY)->where('thoi_gian_bat_dau', '>', now())->pluck('id');

            foreach ($cacBuoi as $id) {
                $buoi = BookingHistory::khoa($id);
                $p = $this->tinhPhi($buoi);

                if (! $chiXemTruoc) {
                    $this->thucHien($buoi, $p, BenHuy::PHU_HUYNH, LoaiTacNhan::USER, trim((string) $lyDo) ?: 'Phụ huynh hủy các buổi còn lại.',
                        $noiNhan ?? $buoi->phuHuynh->noi_nhan_hoan_tien, nguoiDungId: $phuHuynh?->id, thongBao: false);
                }

                $kq['sessions'][] = ['id' => $buoi->id, 'ngay' => BusinessTime::toLocal($buoi->thoi_gian_bat_dau)->toDateString(),
                    'phi_huy' => $p['phi_huy'], 'so_tien_hoan' => $p['so_tien_hoan']];
                $kq['tong_phi'] += $p['phi_huy'];
                $kq['tong_hoan'] += $p['so_tien_hoan'];
            }

            if (! $chiXemTruoc) {
                $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_HUY, 'ly_do' => trim((string) $lyDo) ?: 'Phụ huynh hủy các buổi còn lại.'])->save();
                $this->thongBao->gui($chuoi->nguoiGiuTre->nguoi_dung_id, 'DON_DA_HUY', 'Phụ huynh đã hủy lịch định kỳ',
                    "Lịch định kỳ #DK{$chuoi->id}: ".count($kq['sessions']).' buổi còn lại đã bị hủy.'
                        .($kq['tong_phi'] > 0 ? ' Bạn được bồi thường phí hủy theo chính sách.' : ''),
                    null, ['lich_dinh_ky_id' => $chuoi->id]);
            }

            return $kq;
        };

        // Xem trước: closure không ghi gì (chỉ khóa & đọc) nên dùng chung transaction là an toàn.
        return DB::transaction($chay);
    }

    // =========================================================================
    // Thực hiện
    // =========================================================================

    /**
     * Một lần hủy: hủy yêu cầu đang chờ → chia phí → hoàn tiền → đơn CANCELLED (+ lịch sử, thông báo).
     *
     * @param  array{phi_huy:int, so_tien_hoan:int}  $phi
     */
    private function thucHien(
        DonDatLich $don,
        array $phi,
        BenHuy $ben,
        LoaiTacNhan $tacNhan,
        string $lyDo,
        NoiNhanHoanTien $noiNhan,
        ?int $nguoiDungId = null,
        ?int $adminId = null,
        ?string $lyDoHienThi = null,
        bool $thongBao = true,
        ?TrangThaiTamGiu $tamGiuSau = null,
    ): DonDatLich {
        $this->thanhToan->huyYeuCauDangCho($don);
        $this->escrow->chiaPhiHuy($don, $phi['phi_huy']);
        $this->escrow->hoanTien($don, $phi['so_tien_hoan'], $noiNhan, $lyDoHienThi ?? $lyDo);

        $this->lichSu->chuyen($don, TrangThaiDon::CANCELLED, $tacNhan, $nguoiDungId, $adminId, $lyDo, [
            'ly_do_huy' => $lyDoHienThi ?? $lyDo,
            'ben_huy' => $ben,
            'phi_huy' => $phi['phi_huy'],
            'so_tien_hoan' => $phi['so_tien_hoan'],
            'trang_thai_tam_giu' => $tamGiuSau ?? ($don->so_tien_da_tra > 0 ? TrangThaiTamGiu::DA_XU_LY_HUY : $don->trang_thai_tam_giu),
        ]);

        if ($thongBao) {
            $khi = BusinessTime::toLocal($don->thoi_gian_bat_dau)->format('H:i d/m/Y');
            $tienHoan = $phi['so_tien_hoan'] > 0
                ? ' Số tiền hoàn '.PaymentService::tien($phi['so_tien_hoan']).($noiNhan === NoiNhanHoanTien::VI ? ' đã vào ví CareNest.' : ' sẽ được chuyển về ngân hàng trong 1–3 ngày làm việc.')
                : '';

            if ($ben !== BenHuy::PHU_HUYNH) {
                $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_DA_HUY', 'Lịch hẹn đã bị hủy',
                    "Lịch hẹn #{$don->id} lúc {$khi} đã bị hủy. Lý do: ".($lyDoHienThi ?? $lyDo).'.'.$tienHoan, $don->id);
            } else {
                $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DA_HOAN_TIEN', 'Đã hủy lịch hẹn',
                    "Bạn đã hủy lịch hẹn #{$don->id}.".$tienHoan, $don->id);
            }
            if ($ben !== BenHuy::NGUOI_GIU_TRE) {
                $this->thongBao->gui($don->nguoiGiuTre->nguoi_dung_id, 'DON_DA_HUY', 'Lịch hẹn đã bị hủy',
                    "Lịch hẹn #{$don->id} lúc {$khi} đã bị hủy."
                        .($phi['phi_huy'] > 0 ? ' Bạn được bồi thường một phần phí hủy vào ví.' : ''), $don->id);
            }
        }

        return $don;
    }

    private function hoanToanBo(DonDatLich $don): array
    {
        return ['phi_huy' => 0, 'so_tien_hoan' => $don->so_tien_da_tra];
    }

    private function kiemTraDuocHuy(DonDatLich $don): void
    {
        if (in_array($don->trang_thai, [TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION, TrangThaiDon::DISPUTED], true)) {
            throw LoiNghiepVu::xungDot('Ca làm đã bắt đầu, không thể hủy. Vui lòng dùng "Báo cáo sự cố".', 'KHONG_THE_HUY');
        }
        if (! in_array($don->trang_thai, self::DUOC_HUY, true)) {
            throw LoiNghiepVu::xungDot('Không thể hủy đơn ở trạng thái hiện tại.', 'KHONG_THE_HUY');
        }
    }

    private function gioConLai(DonDatLich $don): float
    {
        return ($don->thoi_gian_bat_dau->getTimestamp() - now()->getTimestamp()) / 3600;
    }

    private function gioMienPhi(DonDatLich $don): int
    {
        return $don->gio_mien_phi_huy_snapshot ?? $this->settings->hienTai()['cancel_free_hours'];
    }

    private function moTaThoiGian(DonDatLich $don): string
    {
        $gio = $this->gioConLai($don);

        return $gio >= 1
            ? 'trước giờ bắt đầu '.((int) floor($gio)).' giờ'
            : ($gio > 0 ? 'trước giờ bắt đầu '.max(1, (int) floor($gio * 60)).' phút' : 'sau giờ bắt đầu');
    }
}
