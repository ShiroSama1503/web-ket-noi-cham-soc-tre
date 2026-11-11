<?php

namespace App\Services;

use App\Enums\LoaiNhatKy;
use App\Enums\TrangThaiDon;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\NguoiDung;
use App\Models\NhatKyCaLam;
use App\Models\NhatKyTep;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Nhật ký ca làm (03 §10). Ảnh trên disk private daily-logs/{booking_id}/…, xem qua URL ký 10 phút. */
class NhatKyService
{
    public const ANH_TOI_DA = 4;

    private const DUOC_GHI = [TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED, TrangThaiDon::IN_PROGRESS];

    public function __construct(
        private readonly PrivateFileService $files,
        private readonly NotificationService $thongBao,
    ) {}

    /** @param list<UploadedFile> $anh */
    public function ghi(int $donId, NguoiDung $nguoiGiuTre, LoaiNhatKy $loai, string $noiDung, array $anh = []): NhatKyCaLam
    {
        $don = DonDatLich::where('nguoi_giu_tre_id', $nguoiGiuTre->nguoiGiuTre->id)->with('phuHuynh')->find($donId);
        if (! $don) {
            throw LoiNghiepVu::khongTimThay('Không tìm thấy ca làm thuộc tài khoản.');
        }
        if (! in_array($don->trang_thai, self::DUOC_GHI, true)) {
            throw LoiNghiepVu::xungDot('Chỉ có thể ghi nhật ký cho ca làm đã được nhận và chưa kết thúc.', 'KHONG_THE_GHI_NHAT_KY');
        }
        if (count($anh) > self::ANH_TOI_DA) {
            throw LoiNghiepVu::khongHopLe('anh', 'Mỗi nhật ký chỉ đính kèm tối đa '.self::ANH_TOI_DA.' ảnh.');
        }

        $daLuu = [];
        try {
            $tep = [];
            foreach ($anh as $file) {
                $duongDan = $this->files->luu($file, "daily-logs/{$don->id}");
                $daLuu[] = $duongDan;
                $tep[] = [
                    'ten_tep_goc' => PrivateFileService::tenGoc($file),
                    'duong_dan_storage' => $duongDan,
                    'loai_tep' => 'IMAGE',
                    'mime_type' => $file->getMimeType() ?: 'image/jpeg',
                    'dung_luong_byte' => max(1, (int) $file->getSize()),
                ];
            }

            $nhatKy = DB::transaction(function () use ($don, $nguoiGiuTre, $loai, $noiDung, $tep) {
                $nhatKy = $don->nhatKy()->make(['loai_nhat_ky' => $loai, 'noi_dung' => trim($noiDung), 'thoi_diem' => now()]);
                $nhatKy->forceFill(['nguoi_dung_id' => $nguoiGiuTre->id])->save();
                $nhatKy->tep()->createMany($tep);

                return $nhatKy;
            });
        } catch (Throwable $e) {
            $this->files->xoa($daLuu);

            throw $e;
        }

        $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'NHAT_KY_MOI', 'Có nhật ký mới của bé',
            $loai->label().': '.mb_substr(trim($noiDung), 0, 120), $don->id);

        return $nhatKy->load(['tep', 'nguoiDung']);
    }

    /** Nhật ký các đơn của người xem, tăng dần theo thời điểm; lọc theo đơn và ngày (giờ VN). */
    public function danhSach(NguoiDung $nguoiXem, ?int $donId, ?string $ngay): Collection
    {
        return NhatKyCaLam::query()
            ->whereHas('donDatLich', fn (Builder $q) => $nguoiXem->laPhuHuynh()
                ? $q->where('phu_huynh_id', $nguoiXem->phuHuynh->id)
                : $q->where('nguoi_giu_tre_id', $nguoiXem->nguoiGiuTre->id))
            ->when($donId, fn (Builder $q) => $q->where('don_dat_lich_id', $donId))
            ->when($ngay, function (Builder $q) use ($ngay) {
                $dau = CarbonImmutable::parse($ngay, BusinessTime::timezone());
                $q->where('thoi_diem', '>=', $dau->utc())->where('thoi_diem', '<', $dau->addDay()->utc());
            })
            ->with(['tep', 'nguoiDung'])
            ->orderBy('thoi_diem')->orderBy('id')
            ->limit(500)
            ->get();
    }

    public function dinhDang(NhatKyCaLam $n): array
    {
        return [
            'id' => $n->id,
            'don_dat_lich_id' => $n->don_dat_lich_id,
            'loai_nhat_ky' => $n->loai_nhat_ky->value,
            'nhan_loai' => $n->loai_nhat_ky->label(),
            'noi_dung' => $n->noi_dung,
            'thoi_diem' => BusinessTime::toIso($n->thoi_diem),
            'nguoi_gui' => $n->nguoiDung->ho_ten,
            'tep' => $n->tep->map(fn (NhatKyTep $t) => [
                'id' => $t->id,
                'loai_tep' => $t->loai_tep->value,
                'url' => $this->files->signedUrl($t->duong_dan_storage, 600),
                'ten_tep_goc' => $t->ten_tep_goc,
            ])->values(),
        ];
    }
}
