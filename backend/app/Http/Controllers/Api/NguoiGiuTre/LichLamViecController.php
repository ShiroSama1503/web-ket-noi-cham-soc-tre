<?php

namespace App\Http\Controllers\Api\NguoiGiuTre;

use App\Http\Controllers\Controller;
use App\Http\Requests\NguoiGiuTre\LichLamViecRequest;
use App\Services\WorkScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Thời gian làm việc của người giữ trẻ đang đăng nhập — 04 §2.9, 03 §7.1. */
class LichLamViecController extends Controller
{
    public function __construct(private readonly WorkScheduleService $lich) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->lich->workSchedule($request->user()->nguoiGiuTre)]);
    }

    public function update(LichLamViecRequest $request): JsonResponse
    {
        $gt = $request->user()->nguoiGiuTre;
        $donNgoaiLich = $this->lich->luu($gt, $request->validated('khung_gio'), $request->caiDat());

        return response()->json(array_filter([
            'message' => 'Đã cập nhật thời gian làm việc.',
            'data' => $this->lich->workSchedule($gt->fresh()),
            'warning' => $donNgoaiLich === [] ? null
                : 'Có '.count($donNgoaiLich).' ca đã nhận nằm ngoài thời gian làm việc mới. Các ca này vẫn giữ nguyên — hãy sắp xếp để đi làm đúng hẹn.',
            'affected_bookings' => $donNgoaiLich,
        ], fn ($v) => $v !== null));
    }
}
