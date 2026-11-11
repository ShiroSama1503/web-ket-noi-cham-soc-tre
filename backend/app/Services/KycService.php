<?php

namespace App\Services;

use App\Enums\LoaiGiayTo;
use App\Enums\TrangThaiDuyet;
use App\Enums\TrangThaiKyc;
use App\Enums\VaiTroAdmin;
use App\Exceptions\LoiNghiepVu;
use App\Models\BangCapXacThuc;
use App\Models\NguoiGiuTre;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * KYC người giữ trẻ (03 §5). Dùng chung cho API người giữ trẻ và Filament admin —
 * admin KHÔNG viết lại logic này (07 §1).
 *
 * trang_thai_kyc không bao giờ sửa tay: luôn tính lại từ giấy tờ (tinhLaiTrangThai),
 * trừ thao tác "hủy xác minh" của admin (VERIFIED → REJECTED kèm lý do).
 */
class KycService
{
    /** 06 §1: được duyệt / từ chối / xem file KYC. */
    public const VAI_TRO_DUYET = [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR];

    /** 03 §5.3: được hủy xác minh. */
    public const VAI_TRO_HUY_XAC_MINH = [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN];

    public const LY_DO_TOI_DA = 2000;

    public function __construct(
        private readonly PrivateFileService $files,
        private readonly NotificationService $thongBao,
    ) {}

    // ---- Người giữ trẻ nộp hồ sơ (03 §5.2) ---------------------------------

    /**
     * Nộp (lại) toàn bộ hồ sơ: chỉ khi NOT_SUBMITTED hoặc REJECTED.
     * Nộp lại sau REJECTED xóa HẾT giấy tờ cũ (kể cả đã duyệt) và file của chúng.
     * Lỗi giữa chừng: rollback DB và xóa các file vừa lưu.
     *
     * @param  list<array{file: UploadedFile, loai: LoaiGiayTo, ky_nang_id: ?int}>  $chungChi
     */
    public function nopHoSo(NguoiGiuTre $nguoiGiuTre, UploadedFile $cccdTruoc, UploadedFile $cccdSau, array $chungChi = []): NguoiGiuTre
    {
        $fileMoi = [];

        try {
            $fileCu = DB::transaction(function () use ($nguoiGiuTre, $cccdTruoc, $cccdSau, $chungChi, &$fileMoi) {
                $gt = NguoiGiuTre::whereKey($nguoiGiuTre->id)->lockForUpdate()->firstOrFail();

                if (! in_array($gt->trang_thai_kyc, [TrangThaiKyc::NOT_SUBMITTED, TrangThaiKyc::REJECTED], true)) {
                    throw LoiNghiepVu::xungDot('Hồ sơ KYC hiện không thể gửi lại.', 'KYC_KHONG_THE_NOP');
                }

                $fileCu = $gt->bangCap()->pluck('duong_dan_storage');
                $gt->bangCap()->delete();

                $giayTo = [
                    ['file' => $cccdTruoc, 'loai' => LoaiGiayTo::CCCD_MAT_TRUOC, 'ky_nang_id' => null],
                    ['file' => $cccdSau, 'loai' => LoaiGiayTo::CCCD_MAT_SAU, 'ky_nang_id' => null],
                    ...$chungChi,
                ];

                foreach ($giayTo as $muc) {
                    $duongDan = $this->files->luu($muc['file'], "kyc/{$gt->id}");
                    $fileMoi[] = $duongDan;

                    $banGhi = $gt->bangCap()->make([
                        'loai_giay_to' => $muc['loai'],
                        'ten_giay_to' => PrivateFileService::tenGoc($muc['file']),
                        'duong_dan_storage' => $duongDan,
                        'ky_nang_nguoi_giu_tre_id' => $muc['ky_nang_id'],
                    ]);
                    $banGhi->trang_thai_duyet = TrangThaiDuyet::PENDING;
                    $banGhi->save();
                }

                $gt->forceFill([
                    'trang_thai_kyc' => TrangThaiKyc::PENDING,
                    'ly_do_huy_xac_minh' => null,
                    'admin_huy_xac_minh_id' => null,
                    'thoi_diem_huy_xac_minh' => null,
                ])->save();

                return $fileCu;
            });
        } catch (Throwable $e) {
            $this->files->xoa($fileMoi);

            throw $e;
        }

        // Chỉ xóa file cũ sau khi DB đã commit.
        $this->files->xoa($fileCu);

        return $nguoiGiuTre->refresh();
    }

    // ---- Admin duyệt (03 §5.3) ----------------------------------------------

    public function duyet(BangCapXacThuc $giayTo, User $admin): BangCapXacThuc
    {
        $this->kiemTraQuyen($admin, self::VAI_TRO_DUYET);

        return DB::transaction(function () use ($giayTo, $admin) {
            $gt = $this->khoaNguoiGiuTre($giayTo->nguoi_giu_tre_id);
            $banGhi = $this->khoaGiayToDangCho($giayTo->id);

            $this->danhDauDaDuyet($banGhi, $admin);
            $this->tinhLaiTrangThai($gt);

            return $banGhi;
        });
    }

    public function tuChoi(BangCapXacThuc $giayTo, User $admin, ?string $lyDo): BangCapXacThuc
    {
        $this->kiemTraQuyen($admin, self::VAI_TRO_DUYET);
        $lyDo = $this->chuanHoaLyDo($lyDo, 'ly_do_tu_choi', 'Vui lòng nhập lý do từ chối.');

        return DB::transaction(function () use ($giayTo, $admin, $lyDo) {
            $gt = $this->khoaNguoiGiuTre($giayTo->nguoi_giu_tre_id);
            $banGhi = $this->khoaGiayToDangCho($giayTo->id);

            $banGhi->forceFill([
                'trang_thai_duyet' => TrangThaiDuyet::REJECTED,
                'admin_duyet_id' => $admin->id,
                'thoi_diem_duyet' => now(),
                'ly_do_tu_choi' => $lyDo,
            ])->save();

            $this->tinhLaiTrangThai($gt);

            return $banGhi;
        });
    }

    /** "Phê duyệt tất cả & Cấp Verified Badge" (06 §3.3): duyệt mọi giấy tờ PENDING trong 1 transaction. */
    public function duyetTatCa(NguoiGiuTre $nguoiGiuTre, User $admin): NguoiGiuTre
    {
        $this->kiemTraQuyen($admin, self::VAI_TRO_DUYET);

        return DB::transaction(function () use ($nguoiGiuTre, $admin) {
            $gt = $this->khoaNguoiGiuTre($nguoiGiuTre->id);

            $dangCho = $gt->bangCap()
                ->where('trang_thai_duyet', TrangThaiDuyet::PENDING)
                ->lockForUpdate()
                ->get();

            if ($dangCho->isEmpty()) {
                throw LoiNghiepVu::xungDot('Không có giấy tờ nào đang chờ duyệt.', 'KYC_KHONG_CO_GIAY_TO_CHO');
            }

            $dangCho->each(fn (BangCapXacThuc $g) => $this->danhDauDaDuyet($g, $admin));
            $this->tinhLaiTrangThai($gt);

            return $gt;
        });
    }

    /**
     * Hủy xác minh: VERIFIED → REJECTED kèm lý do, không gắn với giấy tờ nào (chốt 11/11/2026).
     * Người giữ trẻ phải nộp lại toàn bộ hồ sơ. Đơn đã có không bị ảnh hưởng; chỉ chặn nhận đơn mới (03 §5.5).
     */
    public function huyXacMinh(NguoiGiuTre $nguoiGiuTre, User $admin, ?string $lyDo): NguoiGiuTre
    {
        $this->kiemTraQuyen($admin, self::VAI_TRO_HUY_XAC_MINH);
        $lyDo = $this->chuanHoaLyDo($lyDo, 'ly_do_huy_xac_minh', 'Vui lòng nhập lý do hủy xác minh.');

        return DB::transaction(function () use ($nguoiGiuTre, $admin, $lyDo) {
            $gt = $this->khoaNguoiGiuTre($nguoiGiuTre->id);

            if ($gt->trang_thai_kyc !== TrangThaiKyc::VERIFIED) {
                throw LoiNghiepVu::xungDot('Chỉ hủy xác minh được hồ sơ đang ở trạng thái Đã xác minh.', 'KYC_CHUA_XAC_MINH');
            }

            $gt->forceFill([
                'trang_thai_kyc' => TrangThaiKyc::REJECTED,
                'ly_do_huy_xac_minh' => $lyDo,
                'admin_huy_xac_minh_id' => $admin->id,
                'thoi_diem_huy_xac_minh' => now(),
            ])->save();

            $this->thongBao->gui(
                $gt->nguoi_dung_id,
                'KYC_BI_TU_CHOI',
                'Hồ sơ xác minh của bạn đã bị hủy',
                "Lý do: {$lyDo} Vui lòng nộp lại hồ sơ xác thực để tiếp tục nhận ca làm.",
                null,
                ['trang_thai_kyc' => TrangThaiKyc::REJECTED->value],
            );

            return $gt;
        });
    }

    /** URL xem file (ký 60 giây) — chỉ cho admin có quyền duyệt KYC (03 §5.4). */
    public function urlXemGiayTo(BangCapXacThuc $giayTo, User $admin): string
    {
        $this->kiemTraQuyen($admin, self::VAI_TRO_DUYET);

        return $this->files->signedUrl($giayTo->duong_dan_storage, 60);
    }

    // ---- Tính lại trạng thái (03 §5.3) --------------------------------------

    /**
     * 1. Có giấy tờ REJECTED → REJECTED.
     * 2. Mọi giấy tờ APPROVED và có đủ CCCD 2 mặt → VERIFIED.
     * 3. Còn lại → PENDING.
     */
    public static function trangThaiTuGiayTo(Collection $giayTo): TrangThaiKyc
    {
        if ($giayTo->contains(fn (BangCapXacThuc $g) => $g->trang_thai_duyet === TrangThaiDuyet::REJECTED)) {
            return TrangThaiKyc::REJECTED;
        }

        $daDuyetHet = $giayTo->isNotEmpty()
            && $giayTo->every(fn (BangCapXacThuc $g) => $g->trang_thai_duyet === TrangThaiDuyet::APPROVED);

        $loaiDaDuyet = $giayTo->pluck('loai_giay_to');
        $duCccd = $loaiDaDuyet->contains(LoaiGiayTo::CCCD_MAT_TRUOC) && $loaiDaDuyet->contains(LoaiGiayTo::CCCD_MAT_SAU);

        return $daDuyetHet && $duCccd ? TrangThaiKyc::VERIFIED : TrangThaiKyc::PENDING;
    }

    private function tinhLaiTrangThai(NguoiGiuTre $gt): void
    {
        $giayTo = $gt->bangCap()->get();
        $moi = self::trangThaiTuGiayTo($giayTo);

        if ($moi === $gt->trang_thai_kyc) {
            return;
        }

        $gt->forceFill(['trang_thai_kyc' => $moi])->save();

        if ($moi === TrangThaiKyc::VERIFIED) {
            $this->thongBao->gui(
                $gt->nguoi_dung_id,
                'KYC_DA_DUYET',
                'Hồ sơ của bạn đã được xác minh',
                'Chúc mừng! Hồ sơ của bạn đã được xác minh. Phụ huynh đã có thể tìm thấy và đặt lịch với bạn.',
                null,
                ['trang_thai_kyc' => $moi->value],
            );
        }

        if ($moi === TrangThaiKyc::REJECTED) {
            $lyDo = $giayTo
                ->where('trang_thai_duyet', TrangThaiDuyet::REJECTED)
                ->map(fn (BangCapXacThuc $g) => $g->loai_giay_to->label().': '.$g->ly_do_tu_choi)
                ->implode('; ');

            $this->thongBao->gui(
                $gt->nguoi_dung_id,
                'KYC_BI_TU_CHOI',
                'Hồ sơ xác thực bị từ chối',
                "Lý do: {$lyDo}. Vui lòng cập nhật và nộp lại hồ sơ.",
                null,
                ['trang_thai_kyc' => $moi->value],
            );
        }
    }

    // ---- Hỗ trợ -------------------------------------------------------------

    private function danhDauDaDuyet(BangCapXacThuc $giayTo, User $admin): void
    {
        $giayTo->forceFill([
            'trang_thai_duyet' => TrangThaiDuyet::APPROVED,
            'admin_duyet_id' => $admin->id,
            'thoi_diem_duyet' => now(),
            'ly_do_tu_choi' => null,
        ])->save();
    }

    /** Khóa hồ sơ người giữ trẻ trước để các thao tác duyệt song song được tuần tự hóa. */
    private function khoaNguoiGiuTre(int $id): NguoiGiuTre
    {
        return NguoiGiuTre::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function khoaGiayToDangCho(int $id): BangCapXacThuc
    {
        $giayTo = BangCapXacThuc::whereKey($id)->lockForUpdate()->firstOrFail();

        if ($giayTo->trang_thai_duyet !== TrangThaiDuyet::PENDING) {
            throw LoiNghiepVu::xungDot('Hồ sơ này đã được xử lý trước đó.', 'KYC_DA_XU_LY');
        }

        return $giayTo;
    }

    /** @param list<VaiTroAdmin> $vaiTro */
    private function kiemTraQuyen(User $admin, array $vaiTro): void
    {
        if (! $admin->is_active || ! $admin->laVaiTro(...$vaiTro)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN');
        }
    }

    private function chuanHoaLyDo(?string $lyDo, string $truong, string $thongBaoTrong): string
    {
        $lyDo = trim((string) $lyDo);

        if ($lyDo === '') {
            throw LoiNghiepVu::khongHopLe($truong, $thongBaoTrong);
        }
        if (mb_strlen($lyDo) > self::LY_DO_TOI_DA) {
            throw LoiNghiepVu::khongHopLe($truong, 'Lý do không được dài quá '.self::LY_DO_TOI_DA.' ký tự.');
        }

        return $lyDo;
    }
}
