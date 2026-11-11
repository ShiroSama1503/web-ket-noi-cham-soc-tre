<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CongKhai\GioTrongRequest;
use App\Http\Requests\CongKhai\SoSanhRequest;
use App\Http\Requests\CongKhai\TimKiemRequest;
use App\Http\Resources\NguoiGiuTreCongKhaiResource;
use App\Models\DanhGiaPhanHoi;
use App\Models\KyNangNguoiGiuTre;
use App\Services\BusinessTime;
use App\Services\CaregiverSearchService;
use App\Services\WorkScheduleService;
use Illuminate\Http\JsonResponse;

/** Tìm kiếm & hồ sơ công khai người giữ trẻ — 04 §2.5 (không cần đăng nhập). */
class NguoiGiuTreCongKhaiController extends Controller
{
    public function __construct(
        private readonly CaregiverSearchService $timKiem,
        private readonly WorkScheduleService $lich,
    ) {}

    public function index(TimKiemRequest $request): JsonResponse
    {
        $ketQua = $this->timKiem->timKiem($request->boLoc());

        return response()->json([
            'data' => array_map(fn ($muc) => new NguoiGiuTreCongKhaiResource($muc[0], $muc[1]), $ketQua['items']),
            'meta' => $ketQua['meta'],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $gt = $this->timKiem->chiTiet($id);

        return response()->json(['data' => [
            'caregiver' => new NguoiGiuTreCongKhaiResource($gt),
            'skills' => $gt->kyNang
                ->filter(fn (KyNangNguoiGiuTre $k) => $k->danhMuc->dang_hoat_dong)
                ->map(fn (KyNangNguoiGiuTre $k) => [
                    'id' => $k->danh_muc_ky_nang_id,
                    'ten' => $k->danhMuc->ten,
                    'nhom_ky_nang' => $k->danhMuc->nhom_ky_nang->value,
                    'bieu_tuong' => $k->danhMuc->bieu_tuong,
                    'muc_do' => $k->muc_do?->value,
                    'kinh_nghiem_nam' => $k->kinh_nghiem_nam,
                    'mo_ta_kinh_nghiem' => $k->mo_ta_kinh_nghiem,
                ])->values(),
            'pricing_packages' => NguoiGiuTreCongKhaiResource::goiDangHoatDong($gt),
            'reviews' => $this->timKiem->danhGia($gt)->map(fn (DanhGiaPhanHoi $d) => [
                'id' => $d->id,
                'so_sao' => $d->diem_tong,
                'diem_an_toan' => $d->diem_an_toan,
                'diem_chuyen_mon' => $d->diem_chuyen_mon,
                'diem_thai_do' => $d->diem_thai_do,
                'nhan_xet' => $d->nhan_xet,
                'created_at' => BusinessTime::toIso($d->created_at),
                'ten_phu_huynh' => CaregiverSearchService::tenRutGon($d->nguoiDanhGia->ho_ten),
            ]),
            'work_schedule' => $this->lich->workSchedule($gt),
        ]]);
    }

    /** Chỉ khoảng thời gian — không có thông tin đơn/gia đình (03 §7.3). */
    public function freeTime(GioTrongRequest $request, int $id): JsonResponse
    {
        $gt = $this->timKiem->chiTiet($id);
        [$tu, $den] = $request->khoang();

        $ngay = array_map(
            fn ($n) => collect($n)->except('phut')->all(),
            $this->lich->freeRanges($gt, $tu, $den),
        );

        return response()->json(['data' => $ngay]);
    }

    public function compare(SoSanhRequest $request): JsonResponse
    {
        $ds = $this->timKiem->soSanhNguoi($request->ids(), $request->nhuCauLich());

        return response()->json(['data' => array_map(fn ($muc) => [
            ...(new NguoiGiuTreCongKhaiResource($muc[0], $muc[1]))->resolve($request),
            'work_schedule' => $this->lich->workSchedule($muc[0]),
        ], $ds)]);
    }
}
