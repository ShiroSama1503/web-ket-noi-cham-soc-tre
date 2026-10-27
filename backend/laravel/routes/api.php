
<?php

use App\Http\Middleware\ValidateSupabaseToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// 1. Kiem tra backend
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Backend API is running',
    ]);
});

// 2. Lay danh muc ky nang dang hoat dong
Route::get('/skills/categories', function () {
    $categories = DB::table('danh_muc_ky_nang')
        ->select(
            'id',
            'ten',
            'ma_slug',
            'nhom_ky_nang',
            'mo_ta'
        )
        ->where('dang_hoat_dong', true)
        ->orderBy('nhom_ky_nang')
        ->orderBy('ten')
        ->get();

    return response()->json([
        'count' => $categories->count(),
        'data' => $categories,
    ]);
});

// 3. Danh sach nguoi giu tre da xac minh
Route::get('/caregivers', function (Request $request) {
    $validated = $request->validate([
        'skill_id' => [
            'sometimes',
            'required',
            'integer',
            'min:1',
            'exists:danh_muc_ky_nang,id',
        ],
    ]);

    $query = DB::table('nguoi_giu_tre as gt')
        ->join(
            'nguoi_dung as nd',
            'nd.id',
            '=',
            'gt.nguoi_dung_id'
        )
        ->select(
            'gt.id',
            'nd.ho_ten',
            'gt.gioi_thieu',
            'gt.kinh_nghiem_nam',
            'gt.diem_danh_gia_tb',
            'gt.so_luot_danh_gia',
            'gt.anh_dai_dien',
            'gt.tinh_thanh_id',
            'gt.phuong_xa_id'
        )
        ->where('nd.vai_tro', 'NGUOI_GIU_TRE')
        ->where('nd.trang_thai', 'ACTIVE')
        ->where('gt.trang_thai_kyc', 'VERIFIED');

    if (isset($validated['skill_id'])) {
        $skillId = $validated['skill_id'];

        $query->whereExists(function ($subquery) use ($skillId) {
            $subquery->selectRaw('1')
                ->from('ky_nang_nguoi_giu_tre as kngt')
                ->join(
                    'danh_muc_ky_nang as dmk',
                    'dmk.id',
                    '=',
                    'kngt.danh_muc_ky_nang_id'
                )
                ->whereColumn(
                    'kngt.nguoi_giu_tre_id',
                    'gt.id'
                )
                ->where(
                    'kngt.danh_muc_ky_nang_id',
                    $skillId
                )
                ->where('dmk.dang_hoat_dong', true);
        });
    }

    $caregivers = $query
        ->orderByDesc('gt.diem_danh_gia_tb')
        ->orderByDesc('gt.so_luot_danh_gia')
        ->get();

    return response()->json([
        'count' => $caregivers->count(),
        'data' => $caregivers,
    ]);
});

// 4. Thong tin tai khoan dang dang nhap
Route::get('/auth/me', function (Request $request) {
    $supabaseUser = $request->attributes->get('supabase_user');
    $authId = $supabaseUser['id'] ?? null;

    if (! is_string($authId)) {
        return response()->json([
            'message' => 'Không xác định được người dùng.',
        ], 401);
    }

    $user = DB::table('nguoi_dung')
        ->select(
            'id',
            'ho_ten',
            'email',
            'so_dien_thoai',
            'vai_tro',
            'trang_thai'
        )
        ->where('auth_id', $authId)
        ->first();

    if (! $user) {
        return response()->json([
            'message' => 'Tài khoản Supabase chưa được liên kết với hồ sơ ứng dụng.',
        ], 404);
    }

    if ($user->trang_thai !== 'ACTIVE') {
        return response()->json([
            'message' => 'Tài khoản hiện không hoạt động.',
        ], 403);
    }

    return response()->json([
        'authenticated' => true,
        'user' => $user,
    ]);
})->middleware(ValidateSupabaseToken::class);
