<?php

namespace App\Http\Controllers\Api\NguoiGiuTre;

use App\Http\Controllers\Controller;
use App\Http\Requests\NguoiGiuTre\KyNangRequest;
use App\Http\Resources\KyNangResource;
use App\Models\KyNangNguoiGiuTre;
use App\Services\KyNangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Kỹ năng trong hồ sơ người giữ trẻ — 04 §2.9, 03 §3.3. */
class KyNangController extends Controller
{
    public function __construct(private readonly KyNangService $kyNang) {}

    public function store(KyNangRequest $request): JsonResponse
    {
        $kyNang = $this->kyNang->them($request->user()->nguoiGiuTre, $request->validated());

        return response()->json([
            'message' => 'Đã thêm kỹ năng vào hồ sơ.',
            'data' => new KyNangResource($kyNang->load('danhMuc')),
        ], 201);
    }

    public function update(KyNangRequest $request, int $id): JsonResponse
    {
        $kyNang = $this->kyNang->sua($this->cuaToi($request, $id), $request->validated());

        return response()->json([
            'message' => 'Đã cập nhật kỹ năng.',
            'data' => new KyNangResource($kyNang->load('danhMuc')),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->kyNang->xoa($this->cuaToi($request, $id));

        return response()->json(['message' => 'Đã xóa kỹ năng khỏi hồ sơ.']);
    }

    private function cuaToi(Request $request, int $id): KyNangNguoiGiuTre
    {
        return $request->user()->nguoiGiuTre->kyNang()->findOrFail($id);
    }
}
