<?php

namespace App\Http\Controllers\Api\NguoiGiuTre;

use App\Http\Controllers\Controller;
use App\Http\Requests\NguoiGiuTre\LichNghiRequest;
use App\Models\LichNghiDotXuat;
use App\Services\BusinessTime;
use App\Services\LichNghiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Nghỉ đột xuất — 04 §2.9, 03 §7.5. Khoảng nghỉ của người khác → 404. */
class LichNghiController extends Controller
{
    public function __construct(private readonly LichNghiService $lichNghi) {}

    /** Chỉ khoảng nghỉ chưa kết thúc. */
    public function index(Request $request): JsonResponse
    {
        $ds = $request->user()->nguoiGiuTre->lichNghi()
            ->where('thoi_gian_ket_thuc', '>', now())
            ->orderBy('thoi_gian_bat_dau')
            ->get();

        return response()->json(['data' => $ds->map(fn (LichNghiDotXuat $n) => $this->dinhDang($n))]);
    }

    public function store(LichNghiRequest $request): JsonResponse
    {
        [$lichNghi, $tuChoi] = $this->lichNghi->tao($request->user()->nguoiGiuTre, $request->validated());

        return response()->json([
            'message' => $tuChoi === []
                ? 'Đã thêm khoảng nghỉ.'
                : 'Đã thêm khoảng nghỉ. '.count($tuChoi).' yêu cầu đặt lịch trùng giờ đã được tự động từ chối.',
            'data' => $this->dinhDang($lichNghi),
            'auto_rejected_bookings' => $tuChoi,
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->lichNghi->xoa($request->user()->nguoiGiuTre->lichNghi()->findOrFail($id));

        return response()->json(['message' => 'Đã xóa khoảng nghỉ.']);
    }

    private function dinhDang(LichNghiDotXuat $n): array
    {
        return [
            'id' => $n->id,
            'thoi_gian_bat_dau' => BusinessTime::toIso($n->thoi_gian_bat_dau),
            'thoi_gian_ket_thuc' => BusinessTime::toIso($n->thoi_gian_ket_thuc),
            'ly_do' => $n->ly_do,
            'ca_ngay' => $n->ca_ngay,
        ];
    }
}
