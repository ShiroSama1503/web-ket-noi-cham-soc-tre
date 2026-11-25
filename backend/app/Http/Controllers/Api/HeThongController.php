<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DanhMucKyNang;
use App\Models\PhuongXa;
use App\Models\TinhThanh;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

/** Hệ thống & danh mục công khai — 04 §2.1, 03 §4.4. */
class HeThongController extends Controller
{
    /** Sắp xếp theo tiếng Việt (Đ đứng sau D), không phụ thuộc collation mặc định của database. */
    private const THEO_TEN = 'ten COLLATE "vi-x-icu"';

    public function health(): JsonResponse
    {
        try {
            DB::select('select 1');

            return response()->json(['status' => 'ok', 'database' => 'connected']);
        } catch (Throwable) {
            return response()->json(['status' => 'degraded', 'database' => 'disconnected'], 503);
        }
    }

    public function skillCategories(): JsonResponse
    {
        $danhMuc = DanhMucKyNang::query()
            ->dangHoatDong()
            ->orderBy('nhom_ky_nang')
            ->orderBy('ten')
            ->get(['id', 'ten', 'ma_slug', 'nhom_ky_nang', 'mo_ta', 'bieu_tuong']);

        return $this->danhSach($danhMuc->map(fn (DanhMucKyNang $d) => [
            'id' => $d->id,
            'ten' => $d->ten,
            'ma_slug' => $d->ma_slug,
            'nhom_ky_nang' => $d->nhom_ky_nang->value,
            'mo_ta' => $d->mo_ta,
            'bieu_tuong' => $d->bieu_tuong,
        ])->all());
    }

    public function provinces(): JsonResponse
    {
        return $this->danhSach(
            TinhThanh::query()->dangHoatDong()->orderByRaw(self::THEO_TEN)->get(['id', 'ten'])->toArray(),
        );
    }

    public function wards(Request $request): JsonResponse
    {
        $request->validate([
            'province_id' => ['required', 'integer', Rule::exists('tinh_thanh', 'id')->where('dang_hoat_dong', true)],
        ], [
            'province_id.required' => 'Vui lòng chọn tỉnh/thành.',
            'province_id.exists' => 'Tỉnh/thành không tồn tại.',
        ]);

        return $this->danhSach(
            PhuongXa::query()
                ->dangHoatDong()
                ->where('tinh_thanh_id', $request->integer('province_id'))
                ->orderByRaw(self::THEO_TEN)
                ->get(['id', 'ten'])
                ->toArray(),
        );
    }

    /** Danh sách không phân trang: { count, data } (04 §1.1). */
    private function danhSach(array $data): JsonResponse
    {
        return response()->json(['count' => count($data), 'data' => $data]);
    }
}
