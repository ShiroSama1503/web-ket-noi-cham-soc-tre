<?php

namespace App\Http\Controllers\Api\PhuHuynh;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhuHuynh\TreNhoRequest;
use App\Http\Resources\TreNhoResource;
use App\Models\TreNho;
use App\Services\TreNhoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Hồ sơ trẻ của phụ huynh đang đăng nhập — 04 §2.4. Trẻ của người khác → 404. */
class TreNhoController extends Controller
{
    public function __construct(private readonly TreNhoService $treNho) {}

    public function index(Request $request): JsonResponse
    {
        $ds = $request->user()->phuHuynh->treNho()->latest('id')->get();

        return response()->json(['data' => TreNhoResource::collection($ds)]);
    }

    public function store(TreNhoRequest $request): JsonResponse
    {
        $tre = $this->treNho->tao($request->user()->phuHuynh, $request->validated());

        return response()->json([
            'message' => 'Tạo hồ sơ trẻ thành công.',
            'data' => new TreNhoResource($tre->refresh()),
        ], 201);
    }

    public function update(TreNhoRequest $request, int $id): JsonResponse
    {
        $tre = $this->treNho->sua($this->cuaToi($request, $id), $request->validated());

        return response()->json([
            'message' => 'Cập nhật thành công.',
            'data' => new TreNhoResource($tre),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->treNho->xoa($this->cuaToi($request, $id));

        return response()->json(['message' => 'Đã xóa hồ sơ trẻ thành công.']);
    }

    /** Scope theo phụ huynh hiện tại: không tồn tại hoặc không phải của mình → 404 như nhau. */
    private function cuaToi(Request $request, int $id): TreNho
    {
        return $request->user()->phuHuynh->treNho()->findOrFail($id);
    }
}
