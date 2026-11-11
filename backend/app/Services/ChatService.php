<?php

namespace App\Services;

use App\Enums\LoaiTinNhan;
use App\Enums\TrangThaiDon;
use App\Exceptions\LoiNghiepVu;
use App\Models\CuocTroChuyen;
use App\Models\DonDatLich;
use App\Models\NguoiDung;
use App\Models\ThongBao;
use App\Models\TinNhan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Trò chuyện 1-1 phụ huynh × người giữ trẻ (03 §12) — polling, không phải realtime.
 * Mỗi cặp tối đa 1 hội thoại; chỉ mở được khi 2 bên đã có ít nhất 1 đơn (trừ đơn bị từ chối khi chưa nhận).
 */
class ChatService
{
    public const DO_DAI_TOI_DA = 2000;

    public const PHUT_GOP_THONG_BAO = 10;

    public const GIAY_TRUC_TUYEN = 120;

    public function __construct(
        private readonly PrivateFileService $files,
        private readonly NotificationService $thongBao,
    ) {}

    /** POST /conversations {booking_id} → tạo hoặc trả hội thoại có sẵn của cặp. */
    public function mo(NguoiDung $nguoiDung, int $donId): CuocTroChuyen
    {
        $don = $this->phamViDon(DonDatLich::query(), $nguoiDung)->find($donId);

        if (! $don) {
            throw LoiNghiepVu::khongTimThay('Không tìm thấy lịch hẹn thuộc tài khoản.');
        }
        if ($don->trang_thai === TrangThaiDon::REJECTED && $don->thoi_diem_chap_nhan === null) {
            throw LoiNghiepVu::xungDot('Yêu cầu đã bị từ chối nên không thể mở trò chuyện.', 'KHONG_THE_TRO_CHUYEN');
        }

        $cap = ['phu_huynh_id' => $don->phu_huynh_id, 'nguoi_giu_tre_id' => $don->nguoi_giu_tre_id];

        try {
            return CuocTroChuyen::firstOrCreate($cap, ['don_dat_lich_id' => $don->id]);
        } catch (UniqueConstraintViolationException) {
            return CuocTroChuyen::where($cap)->firstOrFail(); // 2 bên cùng mở một lúc
        }
    }

    /** Danh sách hội thoại, mới hoạt động trước. */
    public function danhSach(NguoiDung $nguoiDung): Collection
    {
        return $this->phamVi(CuocTroChuyen::query(), $nguoiDung)
            ->with(['phuHuynh.nguoiDung', 'nguoiGiuTre.nguoiDung'])
            ->withCount(['tinNhan as so_chua_doc' => fn (Builder $q) => $q->whereNull('da_doc_luc')->where('nguoi_dung_id', '!=', $nguoiDung->id)])
            ->addSelect(['tin_cuoi_id' => TinNhan::select('id')->whereColumn('cuoc_tro_chuyen_id', 'cuoc_tro_chuyen.id')->latest('id')->limit(1)])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (CuocTroChuyen $c) use ($nguoiDung) {
                $doiPhuong = $nguoiDung->laPhuHuynh() ? $c->nguoiGiuTre : $c->phuHuynh;
                $tinCuoi = $c->tin_cuoi_id ? TinNhan::find($c->tin_cuoi_id) : null;

                return [
                    'id' => $c->id,
                    'don_dat_lich_id' => $c->don_dat_lich_id,
                    'doi_phuong' => [
                        'ten' => $doiPhuong->nguoiDung->ho_ten,
                        'anh_dai_dien_url' => $doiPhuong->anh_dai_dien ? Storage::disk('public')->url($doiPhuong->anh_dai_dien) : null,
                        'dang_truc_tuyen' => self::dangTrucTuyen($doiPhuong->nguoi_dung_id),
                    ],
                    'tin_cuoi' => $tinCuoi ? [
                        'loai_tin_nhan' => $tinCuoi->loai_tin_nhan->value,
                        'noi_dung' => $tinCuoi->loai_tin_nhan === LoaiTinNhan::IMAGE ? '[Hình ảnh]' : $tinCuoi->noi_dung,
                        'la_cua_toi' => $tinCuoi->nguoi_dung_id === $nguoiDung->id,
                        'created_at' => BusinessTime::toIso($tinCuoi->created_at),
                    ] : null,
                    'so_chua_doc' => $c->so_chua_doc,
                    'updated_at' => BusinessTime::toIso($c->updated_at),
                ];
            });
    }

    public function timCuaToi(NguoiDung $nguoiDung, int $id): CuocTroChuyen
    {
        return $this->phamVi(CuocTroChuyen::query(), $nguoiDung)->findOrFail($id);
    }

    /** Tin nhắn tăng dần; after_id cho polling, không có thì 50 tin gần nhất. */
    public function tinNhan(CuocTroChuyen $c, ?int $sauId): Collection
    {
        $q = $c->tinNhan();

        return $sauId
            ? $q->where('id', '>', $sauId)->orderBy('id')->limit(200)->get()
            : $q->latest('id')->limit(50)->get()->reverse()->values();
    }

    /** Gửi TEXT (≤ 2000 ký tự) hoặc IMAGE (≤ 5 MB, disk private). */
    public function gui(CuocTroChuyen $c, NguoiDung $nguoiGui, ?string $noiDung, ?UploadedFile $anh): TinNhan
    {
        $noiDung = $noiDung === null ? null : trim($noiDung);
        if (($noiDung === null || $noiDung === '') && ! $anh) {
            throw LoiNghiepVu::khongHopLe('noi_dung', 'Vui lòng nhập tin nhắn hoặc chọn ảnh.');
        }

        $duongDan = $anh ? $this->files->luu($anh, "chat/{$c->id}") : null;

        try {
            $tin = DB::transaction(function () use ($c, $nguoiGui, $noiDung, $duongDan) {
                $tin = $c->tinNhan()->make([
                    'loai_tin_nhan' => $duongDan ? LoaiTinNhan::IMAGE : LoaiTinNhan::TEXT,
                    'noi_dung' => $noiDung ?: null,
                    'duong_dan_storage' => $duongDan,
                ]);
                $tin->forceFill(['nguoi_dung_id' => $nguoiGui->id])->save();
                $c->touch();

                return $tin;
            });
        } catch (\Throwable $e) {
            $this->files->xoa([$duongDan]);

            throw $e;
        }

        $this->thongBaoNeuCan($c, $nguoiGui);

        return $tin;
    }

    /** Mở hội thoại → các tin của bên kia được đánh dấu đã đọc. */
    public function daDoc(CuocTroChuyen $c, NguoiDung $nguoiDoc): int
    {
        return $c->tinNhan()->whereNull('da_doc_luc')->where('nguoi_dung_id', '!=', $nguoiDoc->id)->update(['da_doc_luc' => now()]);
    }

    public function dinhDangTin(TinNhan $t, NguoiDung $nguoiXem): array
    {
        return [
            'id' => $t->id,
            'la_cua_toi' => $t->nguoi_dung_id === $nguoiXem->id,
            'loai_tin_nhan' => $t->loai_tin_nhan->value,
            'noi_dung' => $t->noi_dung,
            'anh_url' => $t->duong_dan_storage ? $this->files->signedUrl($t->duong_dan_storage, 600) : null,
            'da_doc_luc' => BusinessTime::toIso($t->da_doc_luc),
            'created_at' => BusinessTime::toIso($t->created_at),
        ];
    }

    /** "Đang trực tuyến" = có request trong 2 phút gần nhất (cache, không lưu DB — 03 §12). */
    public static function ghiHoatDong(int $nguoiDungId): void
    {
        Cache::put("truc_tuyen:{$nguoiDungId}", true, self::GIAY_TRUC_TUYEN);
    }

    public static function dangTrucTuyen(int $nguoiDungId): bool
    {
        return Cache::has("truc_tuyen:{$nguoiDungId}");
    }

    /** Gộp: tối đa 1 thông báo TIN_NHAN_MOI / hội thoại / 10 phút cho người nhận (03 §13). */
    private function thongBaoNeuCan(CuocTroChuyen $c, NguoiDung $nguoiGui): void
    {
        $c->loadMissing(['phuHuynh', 'nguoiGiuTre']);
        $nguoiNhan = $nguoiGui->laPhuHuynh() ? $c->nguoiGiuTre->nguoi_dung_id : $c->phuHuynh->nguoi_dung_id;

        $vuaBao = ThongBao::query()
            ->where('nguoi_dung_id', $nguoiNhan)->where('loai_thong_bao', 'TIN_NHAN_MOI')
            ->whereRaw("(du_lieu->>'cuoc_tro_chuyen_id')::bigint = ?", [$c->id])
            ->where('created_at', '>', now()->subMinutes(self::PHUT_GOP_THONG_BAO))
            ->exists();

        if (! $vuaBao) {
            $this->thongBao->gui($nguoiNhan, 'TIN_NHAN_MOI', 'Tin nhắn mới', "{$nguoiGui->ho_ten} đã gửi tin nhắn cho bạn.",
                null, ['cuoc_tro_chuyen_id' => $c->id]);
        }
    }

    private function phamVi(Builder $q, NguoiDung $nguoiDung): Builder
    {
        return $nguoiDung->laPhuHuynh()
            ? $q->where('phu_huynh_id', $nguoiDung->phuHuynh->id)
            : $q->where('nguoi_giu_tre_id', $nguoiDung->nguoiGiuTre->id);
    }

    private function phamViDon(Builder $q, NguoiDung $nguoiDung): Builder
    {
        return $this->phamVi($q, $nguoiDung);
    }
}
