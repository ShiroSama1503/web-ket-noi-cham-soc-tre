<?php

namespace App\Services;

use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Exceptions\LoiNghiepVu;
use App\Models\DanhGiaPhanHoi;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\PhuHuynh;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Đánh giá theo HỢP ĐỒNG (03 §11 — chốt 11/11/2026):
 * - Hợp đồng = 1 đơn lẻ COMPLETED, hoặc 1 chuỗi định kỳ đã kết thúc (không còn buổi đang chạy, ≥ 1 buổi COMPLETED).
 * - Chỉ phụ huynh đánh giá người giữ trẻ, 1 lần / hợp đồng, KHÔNG sửa; hạn 14 ngày từ lúc kết thúc.
 * - Phụ huynh đánh giá từ "Lịch sử hợp đồng" (GET /contracts).
 */
class ReviewService
{
    public const NGAY_HAN_DANH_GIA = 14;

    /** Buổi còn "đang chạy" → chuỗi chưa kết thúc. */
    private const DANG_CHAY = [
        TrangThaiDon::PENDING, TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED,
        TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION, TrangThaiDon::DISPUTED,
    ];

    public function __construct(
        private readonly CaregiverRatingService $diem,
        private readonly NotificationService $thongBao,
    ) {}

    // =========================================================================
    // Lịch sử hợp đồng
    // =========================================================================

    /**
     * Các hợp đồng đã kết thúc của phụ huynh, mới kết thúc trước.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function lichSuHopDong(PhuHuynh $phuHuynh): Collection
    {
        $donLe = DonDatLich::query()
            ->where('phu_huynh_id', $phuHuynh->id)->whereNull('lich_dinh_ky_id')
            ->where('trang_thai', TrangThaiDon::COMPLETED)
            ->with(['nguoiGiuTre.nguoiDung', 'treNho', 'danhGia'])
            ->get()
            ->map(fn (DonDatLich $d) => $this->hopDongDonLe($d));

        $chuoi = LichDinhKy::query()
            ->where('phu_huynh_id', $phuHuynh->id)
            ->whereIn('trang_thai', [TrangThaiLichDinhKy::HOAN_THANH, TrangThaiLichDinhKy::DA_DUNG, TrangThaiLichDinhKy::DA_HUY])
            ->with(['nguoiGiuTre.nguoiDung', 'treNho', 'bangGiaDichVu', 'buoi', 'danhGia'])
            ->get()
            ->filter(fn (LichDinhKy $c) => $this->chuoiDaKetThuc($c))
            ->map(fn (LichDinhKy $c) => $this->hopDongChuoi($c));

        return $donLe->concat($chuoi)->sortByDesc('ket_thuc_luc')->values();
    }

    private function hopDongDonLe(DonDatLich $don): array
    {
        $ketThuc = $don->thoi_diem_xac_nhan_hoan_tat ?? $don->thoi_gian_ket_thuc;

        return $this->dinhDang('DON_LE', $don->id, "#{$don->id}", $don->nguoiGiuTre, $don->ten_goi_dich_vu_snapshot,
            $don->treNho->ho_ten, $don->thoi_gian_bat_dau, $don->thoi_gian_ket_thuc, 1, $don->tong_tien, $ketThuc, $don->danhGia->first());
    }

    private function hopDongChuoi(LichDinhKy $chuoi): array
    {
        $daXong = $chuoi->buoi->where('trang_thai', TrangThaiDon::COMPLETED);
        $ketThuc = $daXong->max(fn (DonDatLich $b) => $b->thoi_diem_xac_nhan_hoan_tat ?? $b->thoi_gian_ket_thuc);

        return $this->dinhDang('DINH_KY', $chuoi->id, "DK{$chuoi->id}", $chuoi->nguoiGiuTre, $chuoi->bangGiaDichVu->ten_goi_dich_vu,
            $chuoi->treNho->ho_ten, $daXong->min('thoi_gian_bat_dau'), $daXong->max('thoi_gian_ket_thuc'),
            $daXong->count(), (int) $daXong->sum('tong_tien'), $ketThuc, $chuoi->danhGia, $chuoi->trang_thai->value);
    }

    private function dinhDang(string $loai, int $id, string $ma, $gt, string $goi, string $tre, $tu, $den, int $soBuoi, int $tongTien,
        CarbonInterface $ketThuc, ?DanhGiaPhanHoi $danhGia, ?string $trangThaiChuoi = null): array
    {
        $han = $ketThuc->copy()->addDays(self::NGAY_HAN_DANH_GIA);
        $anh = $gt->anh_dai_dien;

        return [
            'loai' => $loai,
            'id' => $id,
            'ma' => $ma,
            'nguoi_giu_tre' => [
                'id' => $gt->id,
                'ten' => $gt->nguoiDung->ho_ten,
                'anh_dai_dien_url' => $anh ? Storage::disk('public')->url($anh) : null,
            ],
            'ten_goi_dich_vu' => $goi,
            'ten_tre' => $tre,
            'tu' => BusinessTime::toIso($tu),
            'den' => BusinessTime::toIso($den),
            'so_buoi_hoan_thanh' => $soBuoi,
            'tong_tien' => $tongTien,
            'trang_thai_chuoi' => $trangThaiChuoi,
            'ket_thuc_luc' => BusinessTime::toIso($ketThuc),
            'han_danh_gia' => BusinessTime::toIso($han),
            'danh_gia' => $danhGia ? self::tomTatDanhGia($danhGia) : null,
            'co_the_danh_gia' => $danhGia === null && $han->isFuture(),
        ];
    }

    public function chuoiDaKetThuc(LichDinhKy $chuoi): bool
    {
        return in_array($chuoi->trang_thai, [TrangThaiLichDinhKy::HOAN_THANH, TrangThaiLichDinhKy::DA_DUNG, TrangThaiLichDinhKy::DA_HUY], true)
            && $chuoi->buoi->contains(fn (DonDatLich $b) => $b->trang_thai === TrangThaiDon::COMPLETED)
            && ! $chuoi->buoi->contains(fn (DonDatLich $b) => in_array($b->trang_thai, self::DANG_CHAY, true));
    }

    // =========================================================================
    // Đánh giá
    // =========================================================================

    /** @param array{diem_an_toan:int, diem_chuyen_mon:int, diem_thai_do:int, nhan_xet?:?string} $diem */
    public function danhGiaDonLe(DonDatLich $don, NguoiDung $phuHuynh, array $diem): DanhGiaPhanHoi
    {
        return $this->luu(function () use ($don, $phuHuynh, $diem) {
            $don = DonDatLich::whereKey($don->id)->lockForUpdate()->with(['nguoiGiuTre', 'danhGia'])->firstOrFail();

            if ($don->lich_dinh_ky_id) {
                throw LoiNghiepVu::xungDot('Buổi thuộc lịch định kỳ được đánh giá chung cho cả lịch khi lịch kết thúc.', 'DANH_GIA_THEO_CHUOI');
            }
            if ($don->trang_thai !== TrangThaiDon::COMPLETED) {
                throw LoiNghiepVu::xungDot('Chỉ đánh giá được khi ca làm đã hoàn thành.', 'CHUA_HOAN_THANH');
            }
            $this->kiemTraChuaDanhGia($don->danhGia->first(), $don->thoi_diem_xac_nhan_hoan_tat ?? $don->thoi_gian_ket_thuc);

            return $this->tao($phuHuynh, $don->nguoiGiuTre, $diem, donId: $don->id);
        });
    }

    public function danhGiaChuoi(LichDinhKy $chuoi, NguoiDung $phuHuynh, array $diem): DanhGiaPhanHoi
    {
        return $this->luu(function () use ($chuoi, $phuHuynh, $diem) {
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->with(['nguoiGiuTre', 'buoi', 'danhGia'])->firstOrFail();

            if (! $this->chuoiDaKetThuc($chuoi)) {
                throw LoiNghiepVu::xungDot('Chỉ đánh giá được khi lịch định kỳ đã kết thúc và có ít nhất 1 buổi hoàn thành.', 'CHUA_HOAN_THANH');
            }
            $ketThuc = $chuoi->buoi->where('trang_thai', TrangThaiDon::COMPLETED)
                ->max(fn (DonDatLich $b) => $b->thoi_diem_xac_nhan_hoan_tat ?? $b->thoi_gian_ket_thuc);
            $this->kiemTraChuaDanhGia($chuoi->danhGia, $ketThuc);

            return $this->tao($phuHuynh, $chuoi->nguoiGiuTre, $diem, chuoiId: $chuoi->id);
        });
    }

    private function kiemTraChuaDanhGia(?DanhGiaPhanHoi $daCo, CarbonInterface $ketThuc): void
    {
        if ($daCo) {
            throw LoiNghiepVu::xungDot('Bạn đã đánh giá hợp đồng này.', 'DA_DANH_GIA');
        }
        if ($ketThuc->copy()->addDays(self::NGAY_HAN_DANH_GIA)->isPast()) {
            throw LoiNghiepVu::xungDot('Đã hết thời hạn đánh giá ('.self::NGAY_HAN_DANH_GIA.' ngày sau khi kết thúc).', 'HET_HAN_DANH_GIA');
        }
    }

    /** diem_tong = làm tròn trung bình 3 tiêu chí (03 §11). */
    private function tao(NguoiDung $phuHuynh, $nguoiGiuTre, array $diem, ?int $donId = null, ?int $chuoiId = null): DanhGiaPhanHoi
    {
        $tong = (int) round(($diem['diem_an_toan'] + $diem['diem_chuyen_mon'] + $diem['diem_thai_do']) / 3);
        $nhanXet = trim((string) ($diem['nhan_xet'] ?? '')) ?: null;

        $danhGia = new DanhGiaPhanHoi([
            'diem_tong' => $tong,
            'diem_an_toan' => $diem['diem_an_toan'],
            'diem_chuyen_mon' => $diem['diem_chuyen_mon'],
            'diem_thai_do' => $diem['diem_thai_do'],
            'nhan_xet' => $nhanXet,
        ]);
        $danhGia->forceFill([
            'don_dat_lich_id' => $donId,
            'lich_dinh_ky_id' => $chuoiId,
            'nguoi_danh_gia_id' => $phuHuynh->id,
            'nguoi_duoc_danh_gia_id' => $nguoiGiuTre->nguoi_dung_id,
        ])->save();

        $this->diem->refresh($nguoiGiuTre->id);

        $this->thongBao->gui($nguoiGiuTre->nguoi_dung_id, 'DANH_GIA_MOI', 'Bạn có đánh giá mới',
            "Phụ huynh đã đánh giá bạn {$tong}/5 ★ cho ".($chuoiId ? "lịch định kỳ #DK{$chuoiId}" : "lịch hẹn #{$donId}").'.', $donId,
            $chuoiId ? ['lich_dinh_ky_id' => $chuoiId] : null);

        return $danhGia;
    }

    private function luu(callable $viec): DanhGiaPhanHoi
    {
        try {
            return DB::transaction($viec);
        } catch (UniqueConstraintViolationException) {
            throw LoiNghiepVu::xungDot('Bạn đã đánh giá hợp đồng này.', 'DA_DANH_GIA');
        }
    }

    public static function tomTatDanhGia(DanhGiaPhanHoi $d): array
    {
        return [
            'id' => $d->id,
            'diem_tong' => $d->diem_tong,
            'diem_an_toan' => $d->diem_an_toan,
            'diem_chuyen_mon' => $d->diem_chuyen_mon,
            'diem_thai_do' => $d->diem_thai_do,
            'nhan_xet' => $d->nhan_xet,
            'don_dat_lich_id' => $d->don_dat_lich_id,
            'lich_dinh_ky_id' => $d->lich_dinh_ky_id,
            'created_at' => BusinessTime::toIso($d->created_at),
        ];
    }
}
