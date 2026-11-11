<?php

namespace App\Services;

use App\Enums\KetQuaKhieuNai;
use App\Enums\LoaiKhieuNai;
use App\Enums\LoaiTacNhan;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiKhieuNai;
use App\Enums\TrangThaiTamGiu;
use App\Enums\VaiTroAdmin;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\KhieuNai;
use App\Models\NguoiDung;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Khiếu nại & tranh chấp (09 §8) và báo vắng mặt (09 §5.1–5.2).
 *
 * minh_chung = [{duong_dan, ben: NGUOI_TAO|BEN_KIA}] — tối đa 4 ảnh tính chung cả hai bên (CHECK DB).
 * Hai loại bản ghi:
 *  - Khiếu nại thường: đơn → DISPUTED, escrow → TRANH_CHAP; admin quyết định giải ngân / một phần / hoàn.
 *  - Ghi nhận vắng mặt: đơn đã được hủy & xử lý tiền ngay; khiếu nại mở để admin xem xét, chỉ cần "đóng".
 */
class DisputeService
{
    public const ANH_TOI_DA = 4;

    public const GIO_PHAN_HOI = 24;

    public const GIO_MUC_TIEU_XU_LY = 72;

    /** Loại phụ huynh được mở khi chờ xác nhận; trong ca chỉ được mở AN_TOAN (khẩn cấp). */
    private const LOAI_PHU_HUYNH = [LoaiKhieuNai::KHONG_DEN, LoaiKhieuNai::DEN_TRE, LoaiKhieuNai::CHAT_LUONG, LoaiKhieuNai::AN_TOAN, LoaiKhieuNai::THANH_TOAN, LoaiKhieuNai::KHAC];

    private const LOAI_NGUOI_GIU_TRE = [LoaiKhieuNai::THANH_TOAN, LoaiKhieuNai::PHU_HUYNH_VANG_MAT];

    private const VAI_TRO_XU_LY = [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR];

    public function __construct(
        private readonly PrivateFileService $files,
        private readonly BookingHistory $lichSu,
        private readonly BookingStatusService $trangThai,
        private readonly CancellationService $huy,
        private readonly NotificationService $thongBao,
        private readonly AdminNotifier $admin,
    ) {}

    // =========================================================================
    // Mở khiếu nại (POST /bookings/{id}/disputes)
    // =========================================================================

    /** @param list<UploadedFile> $anh */
    public function moKhieuNai(DonDatLich $don, NguoiDung $nguoiTao, LoaiKhieuNai $loai, string $moTa, array $anh = []): KhieuNai
    {
        return $this->voiAnh($anh, "khieu-nai/{$don->id}", function (array $duongDan) use ($don, $nguoiTao, $loai, $moTa) {
            $don = BookingHistory::khoa($don);
            $this->kiemTraDuocMo($don, $nguoiTao, $loai);

            $khieuNai = $this->taoBanGhi($don, $nguoiTao, $loai, $moTa, $duongDan);

            $this->lichSu->chuyen($don, TrangThaiDon::DISPUTED, LoaiTacNhan::USER, $nguoiTao->id,
                lyDo: 'Mở khiếu nại: '.$loai->label().'.', capNhatThem: ['trang_thai_tam_giu' => TrangThaiTamGiu::TRANH_CHAP]);

            $this->thongBaoMo($don, $nguoiTao, $khieuNai, $loai === LoaiKhieuNai::AN_TOAN);

            return $khieuNai;
        });
    }

    private function kiemTraDuocMo(DonDatLich $don, NguoiDung $nguoiTao, LoaiKhieuNai $loai): void
    {
        if ($nguoiTao->laPhuHuynh()) {
            if (! in_array($loai, self::LOAI_PHU_HUYNH, true)) {
                throw LoiNghiepVu::khongHopLe('loai', 'Loại khiếu nại này không áp dụng cho phụ huynh.');
            }
            $hopLe = $don->trang_thai === TrangThaiDon::WAITING_PARENT_CONFIRMATION
                || ($don->trang_thai === TrangThaiDon::IN_PROGRESS && $loai === LoaiKhieuNai::AN_TOAN);
            if (! $hopLe) {
                throw LoiNghiepVu::xungDot($don->trang_thai === TrangThaiDon::IN_PROGRESS
                    ? 'Trong ca làm chỉ báo được sự cố an toàn. Các vấn đề khác vui lòng báo sau khi ca kết thúc.'
                    : 'Chỉ báo cáo sự cố được trong thời gian khiếu nại sau khi ca kết thúc.', 'KHONG_THE_KHIEU_NAI');
            }
            if ($don->trang_thai === TrangThaiDon::WAITING_PARENT_CONFIRMATION && $this->hetHanKhieuNai($don)) {
                throw LoiNghiepVu::xungDot('Đã hết thời gian khiếu nại của ca làm này.', 'HET_HAN_KHIEU_NAI');
            }

            return;
        }

        if (! in_array($loai, self::LOAI_NGUOI_GIU_TRE, true)) {
            throw LoiNghiepVu::khongHopLe('loai', 'Người giữ trẻ chỉ mở được khiếu nại về thanh toán hoặc phụ huynh vắng mặt.');
        }
        if (! in_array($don->trang_thai, [TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION], true)) {
            throw LoiNghiepVu::xungDot('Không thể mở khiếu nại ở trạng thái hiện tại của ca làm.', 'KHONG_THE_KHIEU_NAI');
        }
    }

    private function hetHanKhieuNai(DonDatLich $don): bool
    {
        return $don->thoi_diem_ket_thuc_thuc_te
            && $don->thoi_diem_ket_thuc_thuc_te->copy()->addHours((int) config('carenest.escrow.complaint_hours', 24))->isPast();
    }

    // =========================================================================
    // Báo vắng mặt (POST /bookings/{id}/report-no-show)
    // =========================================================================

    /** @param list<UploadedFile> $anh */
    public function baoVangMat(DonDatLich $don, NguoiDung $nguoiBao, string $moTa, array $anh = []): KhieuNai
    {
        if ($nguoiBao->laNguoiGiuTre() && $anh === []) {
            throw LoiNghiepVu::khongHopLe('anh', 'Vui lòng chụp ít nhất 1 ảnh check-in tại địa chỉ chăm sóc.');
        }

        return $this->voiAnh($anh, "khieu-nai/{$don->id}", function (array $duongDan) use ($don, $nguoiBao, $moTa) {
            $don = BookingHistory::khoa($don);
            $phut = (int) config('carenest.booking.no_show_report_after_minutes', 30);

            if (now()->lt($don->thoi_gian_bat_dau->copy()->addMinutes($phut))) {
                throw LoiNghiepVu::xungDot("Chỉ báo vắng mặt được sau giờ bắt đầu {$phut} phút.", 'CHUA_DEN_GIO_BAO_VANG');
            }

            if ($nguoiBao->laPhuHuynh()) {
                if ($don->trang_thai !== TrangThaiDon::CONFIRMED) {
                    throw LoiNghiepVu::xungDot('Chỉ báo "Người giữ trẻ không đến" khi ca chưa được bắt đầu.', 'KHONG_THE_BAO_VANG');
                }
                $this->huy->huyDoNguoiGiuTreKhongDen($don, $nguoiBao);
                $loai = LoaiKhieuNai::KHONG_DEN;
            } else {
                if (! in_array($don->trang_thai, [TrangThaiDon::CONFIRMED, TrangThaiDon::IN_PROGRESS], true)) {
                    throw LoiNghiepVu::xungDot('Không thể báo phụ huynh vắng mặt ở trạng thái hiện tại của ca làm.', 'KHONG_THE_BAO_VANG');
                }
                $this->huy->huyDoPhuHuynhVangMat($don, $nguoiBao);
                $loai = LoaiKhieuNai::PHU_HUYNH_VANG_MAT;
            }

            $khieuNai = $this->taoBanGhi($don, $nguoiBao, $loai, $moTa, $duongDan);
            $this->admin->gui(self::VAI_TRO_XU_LY, "Báo vắng mặt — đơn #{$don->id}",
                $loai->label().'. Tiền đã được xử lý theo chính sách; vui lòng xem xét và đóng khiếu nại #'.$khieuNai->id.'.');

            return $khieuNai;
        });
    }

    // =========================================================================
    // Phản hồi của bên kia (POST /disputes/{id}/response) — trong 24 giờ
    // =========================================================================

    /** @param list<UploadedFile> $anh */
    public function phanHoi(KhieuNai $khieuNai, NguoiDung $nguoi, string $noiDung, array $anh = []): KhieuNai
    {
        return $this->voiAnh($anh, "khieu-nai/{$khieuNai->don_dat_lich_id}", function (array $duongDan) use ($khieuNai, $nguoi, $noiDung) {
            $kn = KhieuNai::whereKey($khieuNai->id)->lockForUpdate()->firstOrFail();

            if ($kn->nguoi_tao_id === $nguoi->id) {
                throw LoiNghiepVu::xungDot('Bạn là người tạo khiếu nại; chỉ bên còn lại được phản hồi.', 'KHONG_PHAI_BEN_KIA');
            }
            if ($kn->trang_thai === TrangThaiKhieuNai::DA_GIAI_QUYET) {
                throw LoiNghiepVu::xungDot('Khiếu nại đã được giải quyết.', 'KHIEU_NAI_DA_DONG');
            }
            if ($kn->phan_hoi_ben_kia !== null) {
                throw LoiNghiepVu::xungDot('Bạn đã gửi phản hồi cho khiếu nại này.', 'DA_PHAN_HOI');
            }
            if ($kn->created_at->copy()->addHours(self::GIO_PHAN_HOI)->isPast()) {
                throw LoiNghiepVu::xungDot('Đã hết thời gian phản hồi (24 giờ).', 'HET_HAN_PHAN_HOI');
            }
            if (count($kn->minh_chung ?? []) + count($duongDan) > self::ANH_TOI_DA) {
                throw LoiNghiepVu::khongHopLe('anh', 'Khiếu nại chỉ chứa tối đa '.self::ANH_TOI_DA.' ảnh minh chứng (tính cả hai bên).');
            }

            $kn->forceFill([
                'phan_hoi_ben_kia' => trim($noiDung),
                'minh_chung' => [...($kn->minh_chung ?? []), ...array_map(fn ($p) => ['duong_dan' => $p, 'ben' => 'BEN_KIA'], $duongDan)],
            ])->save();

            $this->thongBao->gui($kn->nguoi_tao_id, 'KHIEU_NAI_MOI', 'Bên kia đã phản hồi khiếu nại',
                "Khiếu nại #{$kn->id} của đơn #{$kn->don_dat_lich_id} đã có phản hồi. CareNest đang xem xét.", $kn->don_dat_lich_id);

            return $kn;
        });
    }

    // =========================================================================
    // Admin (Filament — 06) — SUPER_ADMIN / ADMIN / MODERATOR
    // =========================================================================

    public function nhanXuLy(KhieuNai $khieuNai, User $admin): KhieuNai
    {
        $this->kiemTraQuyen($admin);

        return DB::transaction(function () use ($khieuNai, $admin) {
            $kn = KhieuNai::whereKey($khieuNai->id)->lockForUpdate()->firstOrFail();
            if ($kn->trang_thai !== TrangThaiKhieuNai::MO) {
                throw LoiNghiepVu::xungDot('Khiếu nại không còn ở trạng thái mới mở.', 'KHIEU_NAI_DA_XU_LY');
            }
            $kn->forceFill(['trang_thai' => TrangThaiKhieuNai::DANG_XU_LY, 'admin_xu_ly_id' => $admin->id])->save();

            return $kn;
        });
    }

    /**
     * Quyết định cho đơn đang DISPUTED (09 §8): GIAI_NGAN_TOAN_BO / GIAI_NGAN_MOT_PHAN (hoàn X) → COMPLETED;
     * HOAN_TOAN_BO → CANCELLED (ADMIN). Lý do bắt buộc.
     */
    public function quyetDinh(KhieuNai $khieuNai, User $admin, KetQuaKhieuNai $ketQua, string $lyDo, int $soTienHoan = 0): KhieuNai
    {
        $this->kiemTraQuyen($admin);
        $lyDo = $this->lyDoBatBuoc($lyDo);

        return DB::transaction(function () use ($khieuNai, $admin, $ketQua, $lyDo, $soTienHoan) {
            $kn = $this->khoaDangMo($khieuNai);
            $don = BookingHistory::khoa($kn->don_dat_lich_id);

            if ($don->trang_thai !== TrangThaiDon::DISPUTED) {
                throw LoiNghiepVu::xungDot('Tiền của đơn này đã được xử lý theo chính sách; chỉ cần đóng khiếu nại.', 'CHI_CAN_DONG');
            }

            $hoan = match ($ketQua) {
                KetQuaKhieuNai::GIAI_NGAN_TOAN_BO => 0,
                KetQuaKhieuNai::HOAN_TOAN_BO => $don->so_tien_da_tra,
                KetQuaKhieuNai::GIAI_NGAN_MOT_PHAN => $soTienHoan,
            };
            if ($ketQua === KetQuaKhieuNai::GIAI_NGAN_MOT_PHAN && ($hoan <= 0 || $hoan >= $don->tong_tien)) {
                throw LoiNghiepVu::khongHopLe('so_tien_hoan', 'Số tiền hoàn cho phụ huynh phải lớn hơn 0 và nhỏ hơn tổng tiền ca.');
            }

            $ghiChu = "Quyết định khiếu nại #{$kn->id}: {$lyDo}";
            if ($ketQua === KetQuaKhieuNai::HOAN_TOAN_BO) {
                // Từ DISPUTED: CancellationService chỉ cần chia tiền & đổi trạng thái — đơn đã khóa ở trên.
                $this->huy->hoanToanBoDoKhieuNai($don, $admin, $ghiChu);
            } else {
                $this->trangThai->hoanTatDoKhieuNai($don, $admin->id, $ghiChu, $hoan);
            }

            $kn->forceFill([
                'trang_thai' => TrangThaiKhieuNai::DA_GIAI_QUYET,
                'ket_qua' => $ketQua,
                'so_tien_hoan' => $hoan,
                'admin_xu_ly_id' => $admin->id,
                'ly_do_quyet_dinh' => $lyDo,
                'thoi_diem_giai_quyet' => now(),
            ])->save();

            $this->thongBaoQuyetDinh($kn, $don, $ketQua->label().($hoan > 0 ? ' — hoàn '.PaymentService::tien($hoan).' cho phụ huynh' : '').". Lý do: {$lyDo}");

            return $kn;
        });
    }

    /** Đóng khiếu nại ghi nhận vắng mặt (tiền đã xử lý, không có quyết định tiền). */
    public function dong(KhieuNai $khieuNai, User $admin, string $lyDo): KhieuNai
    {
        $this->kiemTraQuyen($admin);
        $lyDo = $this->lyDoBatBuoc($lyDo);

        return DB::transaction(function () use ($khieuNai, $admin, $lyDo) {
            $kn = $this->khoaDangMo($khieuNai);
            $don = DonDatLich::with(['phuHuynh', 'nguoiGiuTre'])->findOrFail($kn->don_dat_lich_id);

            if ($don->trang_thai === TrangThaiDon::DISPUTED) {
                throw LoiNghiepVu::xungDot('Đơn đang tranh chấp — vui lòng chọn quyết định về tiền.', 'CAN_QUYET_DINH');
            }

            $kn->forceFill([
                'trang_thai' => TrangThaiKhieuNai::DA_GIAI_QUYET,
                'admin_xu_ly_id' => $admin->id,
                'ly_do_quyet_dinh' => $lyDo,
                'thoi_diem_giai_quyet' => now(),
            ])->save();

            $this->thongBaoQuyetDinh($kn, $don, "Đã đóng. {$lyDo}");

            return $kn;
        });
    }

    /** URL xem ảnh (ký 10 phút) — chỉ gọi sau khi đã kiểm tra người xem là 1 bên của đơn hoặc admin. */
    public function urlAnh(KhieuNai $khieuNai): array
    {
        return array_map(fn ($a) => [
            'url' => $this->files->signedUrl($a['duong_dan'], 600),
            'ben' => $a['ben'],
        ], $khieuNai->minh_chung ?? []);
    }

    // =========================================================================
    // Hỗ trợ
    // =========================================================================

    /** @param list<string> $duongDan */
    private function taoBanGhi(DonDatLich $don, NguoiDung $nguoiTao, LoaiKhieuNai $loai, string $moTa, array $duongDan): KhieuNai
    {
        if (KhieuNai::where('don_dat_lich_id', $don->id)->where('trang_thai', '!=', TrangThaiKhieuNai::DA_GIAI_QUYET)->exists()) {
            throw LoiNghiepVu::xungDot('Lịch hẹn này đang có khiếu nại chưa giải quyết.', 'DA_CO_KHIEU_NAI');
        }

        return KhieuNai::create([
            'don_dat_lich_id' => $don->id,
            'nguoi_tao_id' => $nguoiTao->id,
            'loai' => $loai,
            'mo_ta' => trim($moTa),
            'minh_chung' => $duongDan === [] ? null : array_map(fn ($p) => ['duong_dan' => $p, 'ben' => 'NGUOI_TAO'], $duongDan),
            'trang_thai' => TrangThaiKhieuNai::MO,
        ]);
    }

    /**
     * Lưu ảnh rồi chạy $viec trong transaction; lỗi → rollback và xóa các ảnh vừa lưu.
     *
     * @param  list<UploadedFile>  $anh
     */
    private function voiAnh(array $anh, string $thuMuc, callable $viec): mixed
    {
        if (count($anh) > self::ANH_TOI_DA) {
            throw LoiNghiepVu::khongHopLe('anh', 'Chỉ được gửi tối đa '.self::ANH_TOI_DA.' ảnh minh chứng.');
        }

        $daLuu = [];
        try {
            foreach ($anh as $file) {
                $daLuu[] = $this->files->luu($file, $thuMuc);
            }

            return DB::transaction(fn () => $viec($daLuu));
        } catch (Throwable $e) {
            $this->files->xoa($daLuu);

            throw $e;
        }
    }

    private function thongBaoMo(DonDatLich $don, NguoiDung $nguoiTao, KhieuNai $kn, bool $khanCap): void
    {
        $benKia = $nguoiTao->laPhuHuynh() ? $don->nguoiGiuTre->nguoi_dung_id : $don->phuHuynh->nguoi_dung_id;

        $this->thongBao->gui($benKia, 'KHIEU_NAI_MOI', 'Có khiếu nại về ca làm',
            "Đơn #{$don->id} có khiếu nại: {$kn->loai->label()}. Bạn có 24 giờ để gửi phản hồi. Tiền của ca đang được CareNest tạm giữ.", $don->id);
        $this->thongBao->gui($nguoiTao->id, 'KHIEU_NAI_MOI', 'Đã tiếp nhận khiếu nại',
            "Khiếu nại #{$kn->id} đã được tiếp nhận. CareNest sẽ xử lý trong vòng ".self::GIO_MUC_TIEU_XU_LY.' giờ. Tiền vẫn được giữ an toàn.', $don->id);

        $this->admin->gui(self::VAI_TRO_XU_LY,
            ($khanCap ? '🚨 KHẨN — ' : '')."Khiếu nại mới #{$kn->id} — đơn #{$don->id}",
            $kn->loai->label().': '.mb_substr($kn->mo_ta, 0, 200), $khanCap ? 'danger' : 'warning');
    }

    private function thongBaoQuyetDinh(KhieuNai $kn, DonDatLich $don, string $noiDung): void
    {
        foreach ([$don->phuHuynh->nguoi_dung_id, $don->nguoiGiuTre->nguoi_dung_id] as $nguoiNhan) {
            $this->thongBao->gui($nguoiNhan, 'KHIEU_NAI_DA_XU_LY', 'Khiếu nại đã được xử lý',
                "Khiếu nại #{$kn->id} (đơn #{$don->id}): {$noiDung}", $don->id);
        }
    }

    private function khoaDangMo(KhieuNai $khieuNai): KhieuNai
    {
        $kn = KhieuNai::whereKey($khieuNai->id)->lockForUpdate()->firstOrFail();
        if ($kn->trang_thai === TrangThaiKhieuNai::DA_GIAI_QUYET) {
            throw LoiNghiepVu::xungDot('Khiếu nại đã được giải quyết trước đó.', 'KHIEU_NAI_DA_DONG');
        }

        return $kn;
    }

    private function kiemTraQuyen(User $admin): void
    {
        if (! $admin->is_active || ! $admin->laVaiTro(...self::VAI_TRO_XU_LY)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN');
        }
    }

    private function lyDoBatBuoc(string $lyDo): string
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '') {
            throw LoiNghiepVu::khongHopLe('ly_do_quyet_dinh', 'Vui lòng nhập lý do quyết định.');
        }

        return $lyDo;
    }
}
