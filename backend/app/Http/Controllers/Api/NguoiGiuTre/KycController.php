<?php

namespace App\Http\Controllers\Api\NguoiGiuTre;

use App\Http\Controllers\Controller;
use App\Http\Requests\NguoiGiuTre\NopKycRequest;
use App\Models\BangCapXacThuc;
use App\Services\BusinessTime;
use App\Services\KycService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** KYC của người giữ trẻ đang đăng nhập — 04 §2.9, 03 §5. */
class KycController extends Controller
{
    public function __construct(private readonly KycService $kyc) {}

    /** Người giữ trẻ chỉ xem danh sách giấy tờ (không xem lại ảnh) — 03 §5.4. */
    public function show(Request $request): JsonResponse
    {
        $nguoiGiuTre = $request->user()->nguoiGiuTre;

        $giayTo = $nguoiGiuTre->bangCap()->orderBy('id')->get()->map(fn (BangCapXacThuc $g) => [
            'id' => $g->id,
            'loai_giay_to' => $g->loai_giay_to->value,
            'ten_giay_to' => $g->ten_giay_to,
            'ky_nang_nguoi_giu_tre_id' => $g->ky_nang_nguoi_giu_tre_id,
            'trang_thai_duyet' => $g->trang_thai_duyet->value,
            'ly_do_tu_choi' => $g->ly_do_tu_choi,
            'thoi_diem_duyet' => BusinessTime::toIso($g->thoi_diem_duyet),
            'created_at' => BusinessTime::toIso($g->created_at),
        ]);

        return response()->json(['data' => [
            'status' => $nguoiGiuTre->trang_thai_kyc->value,
            'ly_do_huy_xac_minh' => $nguoiGiuTre->ly_do_huy_xac_minh,
            'documents' => $giayTo,
        ]]);
    }

    public function store(NopKycRequest $request): JsonResponse
    {
        $nguoiGiuTre = $this->kyc->nopHoSo(
            $request->user()->nguoiGiuTre,
            $request->file('cccd_front'),
            $request->file('cccd_back'),
            $request->chungChi(),
        );

        return response()->json([
            'message' => 'Hồ sơ đã được gửi thành công! Chúng tôi sẽ kiểm tra trong vòng 24 giờ.',
            'data' => ['status' => $nguoiGiuTre->trang_thai_kyc->value],
        ], 201);
    }
}
