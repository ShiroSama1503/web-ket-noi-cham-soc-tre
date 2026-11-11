<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HoSo\AnhDaiDienRequest;
use App\Http\Requests\HoSo\CapNhatHoSoRequest;
use App\Http\Resources\HoSoResource;
use App\Http\Resources\KyNangResource;
use App\Http\Resources\NguoiDungResource;
use App\Models\NguoiDung;
use App\Services\HoSoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Hồ sơ tài khoản — 04 §2.3 (GET /auth/profile, PATCH /auth/profile, POST /auth/avatar) và GET /caregiver/profile. */
class HoSoController extends Controller
{
    public function __construct(private readonly HoSoService $hoSo) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->duLieu($request->user())]);
    }

    public function update(CapNhatHoSoRequest $request): JsonResponse
    {
        $this->hoSo->capNhat($request->user(), $request->validated());

        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công.',
            'data' => $this->duLieu($request->user()->fresh()),
        ]);
    }

    public function avatar(AnhDaiDienRequest $request): JsonResponse
    {
        $url = $this->hoSo->doiAnhDaiDien($request->user(), $request->file('avatar'));

        return response()->json([
            'message' => 'Đã cập nhật ảnh đại diện.',
            'data' => ['anh_dai_dien_url' => $url],
        ]);
    }

    /** @return array{user: NguoiDungResource, profile: HoSoResource, skills?: mixed} */
    private function duLieu(NguoiDung $nguoiDung): array
    {
        $hoSo = $nguoiDung->hoSo()->load(['tinhThanh', 'phuongXa']);

        $duLieu = [
            'user' => new NguoiDungResource($nguoiDung),
            'profile' => new HoSoResource($hoSo),
        ];

        if ($nguoiDung->laNguoiGiuTre()) {
            // Hồ sơ của chính mình chỉ hiện kỹ năng có danh mục đang hoạt động (03 §3.3).
            $duLieu['skills'] = KyNangResource::collection(
                $hoSo->kyNang()
                    ->whereHas('danhMuc', fn (Builder $q) => $q->where('dang_hoat_dong', true))
                    ->with('danhMuc')
                    ->orderBy('id')
                    ->get(),
            );
        }

        return $duLieu;
    }
}
