<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DanhGiaPhanHoi;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Services\CaregiverSearchService;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lịch sử hợp đồng & đánh giá — 03 §11 (chốt 11/11/2026), 04 §2.11. */
class DanhGiaController extends Controller
{
    private const QUY_TAC = [
        'diem_an_toan' => ['required', 'integer', 'between:1,5'],
        'diem_chuyen_mon' => ['required', 'integer', 'between:1,5'],
        'diem_thai_do' => ['required', 'integer', 'between:1,5'],
        'nhan_xet' => ['nullable', 'string', 'max:2000'],
    ];

    private const TEN_TRUONG = [
        'diem_an_toan' => 'điểm an toàn & chu đáo',
        'diem_chuyen_mon' => 'điểm chuyên môn',
        'diem_thai_do' => 'điểm thái độ & đúng giờ',
        'nhan_xet' => 'nhận xét',
    ];

    public function __construct(private readonly ReviewService $danhGia) {}

    /** GET /contracts?chua_danh_gia=1 (PH) — lịch sử hợp đồng đã kết thúc. */
    public function contracts(Request $request): JsonResponse
    {
        $ds = $this->danhGia->lichSuHopDong($request->user()->phuHuynh)
            ->when($request->boolean('chua_danh_gia'), fn ($c) => $c->where('co_the_danh_gia', true)->values());

        return response()->json(['data' => $ds, 'meta' => ['total' => $ds->count(), 'cho_danh_gia' => $ds->where('co_the_danh_gia', true)->count()]]);
    }

    /** POST /bookings/{id}/review (PH) — đơn lẻ. */
    public function reviewBooking(Request $request, int $id): JsonResponse
    {
        $duLieu = $request->validate(self::QUY_TAC, [], self::TEN_TRUONG);
        $don = DonDatLich::where('phu_huynh_id', $request->user()->phuHuynh->id)->findOrFail($id);

        return $this->daTao($this->danhGia->danhGiaDonLe($don, $request->user(), $duLieu));
    }

    /** POST /recurring-bookings/{id}/review (PH) — cả chuỗi. */
    public function reviewSeries(Request $request, int $id): JsonResponse
    {
        $duLieu = $request->validate(self::QUY_TAC, [], self::TEN_TRUONG);
        $chuoi = LichDinhKy::where('phu_huynh_id', $request->user()->phuHuynh->id)->findOrFail($id);

        return $this->daTao($this->danhGia->danhGiaChuoi($chuoi, $request->user(), $duLieu));
    }

    /** GET /reviews/mine — PH: đánh giá đã viết; GT: đánh giá đã nhận. */
    public function mine(Request $request): JsonResponse
    {
        $nguoiDung = $request->user();
        $trang = DanhGiaPhanHoi::query()
            ->where($nguoiDung->laPhuHuynh() ? 'nguoi_danh_gia_id' : 'nguoi_duoc_danh_gia_id', $nguoiDung->id)
            // Người giữ trẻ không thấy đánh giá admin đã ẩn (06 §3.7); phụ huynh vẫn thấy bài mình viết.
            ->when(! $nguoiDung->laPhuHuynh(), fn ($q) => $q->where('bi_an', false))
            ->with(['nguoiDanhGia:id,ho_ten', 'nguoiDuocDanhGia:id,ho_ten'])
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $trang->getCollection()->map(fn (DanhGiaPhanHoi $d) => [
                ...ReviewService::tomTatDanhGia($d),
                'ten_nguoi_giu_tre' => $d->nguoiDuocDanhGia->ho_ten,
                'ten_phu_huynh' => $nguoiDung->laPhuHuynh() ? $d->nguoiDanhGia->ho_ten : CaregiverSearchService::tenRutGon($d->nguoiDanhGia->ho_ten),
            ]),
            'meta' => ['current_page' => $trang->currentPage(), 'per_page' => $trang->perPage(), 'total' => $trang->total(), 'last_page' => $trang->lastPage(),
                'diem_trung_binh' => $nguoiDung->laNguoiGiuTre() ? $nguoiDung->nguoiGiuTre->diem_danh_gia_tb : null],
        ]);
    }

    private function daTao(DanhGiaPhanHoi $d): JsonResponse
    {
        return response()->json(['message' => 'Cảm ơn bạn đã đánh giá!', 'data' => ReviewService::tomTatDanhGia($d->fresh())], 201);
    }
}
