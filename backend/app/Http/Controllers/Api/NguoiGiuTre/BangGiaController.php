<?php

namespace App\Http\Controllers\Api\NguoiGiuTre;

use App\Http\Controllers\Controller;
use App\Http\Requests\NguoiGiuTre\BangGiaRequest;
use App\Http\Resources\BangGiaResource;
use App\Models\BangGiaDichVu;
use App\Services\BangGiaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Bảng giá dịch vụ của người giữ trẻ — 04 §2.9, 03 §6. Không có endpoint xóa. */
class BangGiaController extends Controller
{
    public function __construct(private readonly BangGiaService $bangGia) {}

    /** Gói đang hoạt động trước, rồi theo tên. */
    public function index(Request $request): JsonResponse
    {
        $ds = $request->user()->nguoiGiuTre->bangGia()
            ->with('danhMucKyNang')
            ->orderByDesc('dang_hoat_dong')
            ->orderBy('ten_goi_dich_vu')
            ->get();

        return response()->json(['data' => BangGiaResource::collection($ds)]);
    }

    public function store(BangGiaRequest $request): JsonResponse
    {
        $goi = $this->bangGia->tao($request->user()->nguoiGiuTre, $request->validated());

        return response()->json([
            'message' => 'Đã thêm gói dịch vụ.',
            'data' => new BangGiaResource($goi->load('danhMucKyNang')),
        ], 201);
    }

    public function update(BangGiaRequest $request, int $id): JsonResponse
    {
        $goi = $this->bangGia->sua($this->cuaToi($request, $id), $request->validated());

        return response()->json([
            'message' => 'Đã cập nhật gói dịch vụ.',
            'data' => new BangGiaResource($goi->load('danhMucKyNang')),
        ]);
    }

    private function cuaToi(Request $request, int $id): BangGiaDichVu
    {
        return $request->user()->nguoiGiuTre->bangGia()->findOrFail($id);
    }
}
