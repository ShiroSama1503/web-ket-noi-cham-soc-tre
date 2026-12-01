<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\DanhGiaPhanHoi;
use App\Models\NguoiGiuTre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tìm kiếm & hồ sơ công khai người giữ trẻ (03 §4, §7.4; 04 §2.5).
 * Chỉ người ACTIVE + VERIFIED (scope congKhai). Không bao giờ trả email/SĐT/ngân hàng/KYC.
 */
class CaregiverSearchService
{
    /** Giá thấp nhất trong các gói đang hoạt động — dùng cho lọc & sắp xếp theo giá. */
    private const GIA_THAP_NHAT_SQL = '(select min(b.don_gia) from bang_gia_dich_vu b where b.nguoi_giu_tre_id = nguoi_giu_tre.id and b.dang_hoat_dong = true)';

    private const QUAN_HE_THE = ['nguoiDung', 'tinhThanh', 'phuongXa', 'lichLamViec', 'kyNang.danhMuc', 'bangGia'];

    public function __construct(private readonly WorkScheduleService $lich) {}

    /**
     * @param  array{search:?string, skill_id:?int, province_id:?int, ward_id:?int, price_min:?int, price_max:?int,
     *               service_type:?string, min_rating:?float, need:?array, sort:?string, page:int, per_page:int}  $boLoc
     * @return array{items: list<array{0: NguoiGiuTre, 1: ?array}>, meta: array{current_page:int, per_page:int, total:int, last_page:int}}
     */
    public function timKiem(array $boLoc): array
    {
        $query = $this->truyVan($boLoc);
        $sort = $boLoc['sort'] ?? ($boLoc['need'] ? 'schedule_fit' : null);

        // Không lọc theo lịch: phân trang thẳng trong SQL.
        if ($boLoc['need'] === null) {
            $this->sapXepSql($query, $sort);
            $trang = $query->with(self::QUAN_HE_THE)->paginate($boLoc['per_page'], ['nguoi_giu_tre.*'], 'page', $boLoc['page']);

            return [
                'items' => $trang->getCollection()->map(fn (NguoiGiuTre $gt) => [$gt, null])->all(),
                'meta' => $this->meta($trang->currentPage(), $trang->perPage(), $trang->total()),
            ];
        }

        // Lọc theo lịch: độ phù hợp tính từ khung giờ nên lọc + sắp xếp ở PHP.
        // Lọc sơ bộ bằng SQL: người không làm việc vào thứ nào phụ huynh cần thì chắc chắn không đáp ứng
        // (dap_ung = 0) — bỏ ngay để không phải tải và tính lịch cho họ.
        $query->whereHas('lichLamViec', fn (Builder $l) => $l->whereIn('thu_trong_tuan', $boLoc['need']['thu']));
        $ketQua = $query->with(self::QUAN_HE_THE)->get()
            ->map(fn (NguoiGiuTre $gt) => [$gt, $this->lich->scheduleMatch($gt, $boLoc['need'])])
            ->filter(fn ($muc) => $muc[1]['dap_ung'] >= 1)
            ->sort(fn ($a, $b) => $this->soSanh($a, $b, $sort))
            ->values();

        $tong = $ketQua->count();

        return [
            'items' => $ketQua->forPage($boLoc['page'], $boLoc['per_page'])->values()->all(),
            'meta' => $this->meta($boLoc['page'], $boLoc['per_page'], $tong),
        ];
    }

    /** Hồ sơ công khai; không thỏa điều kiện hiển thị → 404 (03 §4.1). */
    public function chiTiet(int $id): NguoiGiuTre
    {
        $gt = NguoiGiuTre::congKhai()->with(self::QUAN_HE_THE)->find($id);

        if (! $gt) {
            throw LoiNghiepVu::khongTimThay('Không tìm thấy hồ sơ người giữ trẻ.');
        }

        return $gt;
    }

    /**
     * So sánh tối đa 3 người, giữ đúng thứ tự `ids`; người không công khai bị bỏ qua.
     *
     * @param  list<int>  $ids
     * @return list<array{0: NguoiGiuTre, 1: ?array}>
     */
    public function soSanhNguoi(array $ids, ?array $need): array
    {
        /** @var Collection<int, NguoiGiuTre> $ds */
        $ds = NguoiGiuTre::congKhai()->with(self::QUAN_HE_THE)->whereKey($ids)->get()->keyBy('id');

        return collect($ids)
            ->filter(fn ($id) => $ds->has($id))
            ->map(fn ($id) => [$ds[$id], $need ? $this->lich->scheduleMatch($ds[$id], $need) : null])
            ->values()
            ->all();
    }

    /** Đánh giá người giữ trẻ nhận được, mới nhất trước. */
    public function danhGia(NguoiGiuTre $gt, int $gioiHan = 20): Collection
    {
        return DanhGiaPhanHoi::query()
            ->where('nguoi_duoc_danh_gia_id', $gt->nguoi_dung_id)
            ->where('bi_an', false)
            ->with('nguoiDanhGia:id,ho_ten')
            ->latest('id')
            ->limit($gioiHan)
            ->get();
    }

    /** "Lê Văn Minh" → "Lê M." (không lộ họ tên đầy đủ người đánh giá). */
    public static function tenRutGon(string $hoTen): string
    {
        $tu = preg_split('/\s+/u', trim($hoTen)) ?: [];

        return count($tu) >= 2 ? $tu[0].' '.mb_substr(end($tu), 0, 1).'.' : trim($hoTen);
    }

    // ---- Truy vấn -----------------------------------------------------------

    private function truyVan(array $boLoc): Builder
    {
        $q = NguoiGiuTre::congKhai()->select('nguoi_giu_tre.*');

        if (filled($boLoc['search'])) {
            $tuKhoa = '%'.addcslashes($boLoc['search'], '%_\\').'%';
            $q->where(fn (Builder $w) => $w
                ->where('gioi_thieu', 'ilike', $tuKhoa)
                ->orWhere('dia_chi_lam_viec', 'ilike', $tuKhoa)
                ->orWhereHas('nguoiDung', fn (Builder $u) => $u->where('ho_ten', 'ilike', $tuKhoa)));
        }

        if ($boLoc['skill_id']) {
            $q->whereHas('kyNang', fn (Builder $k) => $k
                ->where('danh_muc_ky_nang_id', $boLoc['skill_id'])
                ->whereHas('danhMuc', fn (Builder $d) => $d->where('dang_hoat_dong', true)));
        }

        if ($boLoc['province_id']) {
            $q->where('tinh_thanh_id', $boLoc['province_id']);
        }
        if ($boLoc['ward_id']) {
            $q->where('phuong_xa_id', $boLoc['ward_id']);
        }
        if ($boLoc['price_min'] !== null) {
            $q->whereRaw(self::GIA_THAP_NHAT_SQL.' >= ?', [$boLoc['price_min']]);
        }
        if ($boLoc['price_max'] !== null) {
            $q->whereRaw(self::GIA_THAP_NHAT_SQL.' <= ?', [$boLoc['price_max']]);
        }
        if ($boLoc['service_type']) {
            $q->whereHas('bangGia', fn (Builder $b) => $b->dangHoatDong()->where('loai_dich_vu', $boLoc['service_type']));
        }
        if ($boLoc['min_rating'] !== null) {
            $q->where('diem_danh_gia_tb', '>=', $boLoc['min_rating']);
        }

        return $q;
    }

    /** Người đang tạm ngưng luôn xếp cuối (03 §7.4). */
    private function sapXepSql(Builder $q, ?string $sort): void
    {
        $homNay = BusinessTime::now()->toDateString();
        $q->orderByRaw(
            "case when trang_thai_nhan_viec = 'TAM_NGUNG' and (tam_ngung_den is null or tam_ngung_den >= ?) then 1 else 0 end",
            [$homNay],
        );

        match ($sort) {
            'price_asc' => $q->orderByRaw(self::GIA_THAP_NHAT_SQL.' asc nulls last'),
            'price_desc' => $q->orderByRaw(self::GIA_THAP_NHAT_SQL.' desc nulls last'),
            'experience' => $q->orderByDesc('kinh_nghiem_nam'),
            default => null,
        };

        $q->orderByDesc('diem_danh_gia_tb')->orderByDesc('so_luot_danh_gia')->orderBy('nguoi_giu_tre.id');
    }

    /** Sắp xếp khi có lọc theo lịch. */
    private function soSanh(array $a, array $b, ?string $sort): int
    {
        [$gtA, $khopA] = $a;
        [$gtB, $khopB] = $b;
        $homNay = BusinessTime::now();

        $tamNgung = $this->lich->dangTamNgung($gtA, $homNay) <=> $this->lich->dangTamNgung($gtB, $homNay);
        if ($tamNgung !== 0) {
            return $tamNgung;
        }

        $giaA = $this->giaThapNhat($gtA);
        $giaB = $this->giaThapNhat($gtB);

        $theoTieuChi = match ($sort) {
            'price_asc' => ($giaA === null) <=> ($giaB === null) ?: $giaA <=> $giaB,
            'price_desc' => ($giaA === null) <=> ($giaB === null) ?: $giaB <=> $giaA,
            'experience' => $gtB->kinh_nghiem_nam <=> $gtA->kinh_nghiem_nam,
            'schedule_fit' => ($khopB['dap_ung'] / max(1, $khopB['tong'])) <=> ($khopA['dap_ung'] / max(1, $khopA['tong'])),
            default => 0,
        };

        return $theoTieuChi
            ?: $gtB->diem_danh_gia_tb <=> $gtA->diem_danh_gia_tb
            ?: $gtB->so_luot_danh_gia <=> $gtA->so_luot_danh_gia
            ?: $gtA->id <=> $gtB->id;
    }

    /** Giá thấp nhất từ quan hệ bangGia đã eager load (null nếu chưa có gói đang hoạt động). */
    public function giaThapNhat(NguoiGiuTre $gt): ?int
    {
        $min = $gt->bangGia->where('dang_hoat_dong', true)->min('don_gia');

        return $min === null ? null : (int) $min;
    }

    private function meta(int $trang, int $moiTrang, int $tong): array
    {
        return [
            'current_page' => $trang,
            'per_page' => $moiTrang,
            'total' => $tong,
            'last_page' => max(1, (int) ceil($tong / $moiTrang)),
        ];
    }
}
