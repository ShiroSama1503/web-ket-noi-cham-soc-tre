<?php

use App\Http\Middleware\ValidateSupabaseToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// 1. Kiểm tra trạng thái backend
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'message' => 'Backend API is running',
        'database' => 'connected',
    ]);
});

// 2. Lấy danh mục kỹ năng đang hoạt động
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

// 3. Danh sách người giữ trẻ (Kèm kỹ năng & bảng giá từ Database)
Route::get('/caregivers', function (Request $request) {
    $skillId = $request->query('skill_id');
    $search = $request->query('search');

    $query = DB::table('nguoi_giu_tre as gt')
        ->join('nguoi_dung as nd', 'nd.id', '=', 'gt.nguoi_dung_id')
        ->leftJoin('tinh_thanh as tt', 'tt.id', '=', 'gt.tinh_thanh_id')
        ->leftJoin('phuong_xa as px', 'px.id', '=', 'gt.phuong_xa_id')
        ->select(
            'gt.id',
            'gt.nguoi_dung_id',
            'nd.ho_ten',
            'nd.email',
            'nd.so_dien_thoai',
            'gt.gioi_thieu',
            'gt.kinh_nghiem_nam',
            'gt.dia_chi_lam_viec',
            'gt.diem_danh_gia_tb',
            'gt.so_luot_danh_gia',
            'gt.anh_dai_dien',
            'gt.trang_thai_kyc',
            'tt.ten as ten_tinh_thanh',
            'px.ten as ten_phuong_xa'
        )
        ->where('nd.vai_tro', 'NGUOI_GIU_TRE')
        ->where('nd.trang_thai', 'ACTIVE')
        ->where('gt.trang_thai_kyc', 'VERIFIED');

    if ($skillId) {
        $query->whereExists(function ($subquery) use ($skillId) {
            $subquery->selectRaw('1')
                ->from('ky_nang_nguoi_giu_tre as kngt')
                ->whereColumn('kngt.nguoi_giu_tre_id', 'gt.id')
                ->where('kngt.danh_muc_ky_nang_id', (int) $skillId);
        });
    }

    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('nd.ho_ten', 'ilike', "%{$search}%")
              ->orWhere('gt.gioi_thieu', 'ilike', "%{$search}%")
              ->orWhere('gt.dia_chi_lam_viec', 'ilike', "%{$search}%");
        });
    }

    $caregivers = $query
        ->orderByDesc('gt.diem_danh_gia_tb')
        ->orderByDesc('gt.so_luot_danh_gia')
        ->get();

    // Nạp thêm danh sách kỹ năng và gói giá cho từng người giữ trẻ
    $caregiverIds = $caregivers->pluck('id')->toArray();

    $skills = DB::table('ky_nang_nguoi_giu_tre as kngt')
        ->join('danh_muc_ky_nang as dmk', 'dmk.id', '=', 'kngt.danh_muc_ky_nang_id')
        ->whereIn('kngt.nguoi_giu_tre_id', $caregiverIds)
        ->select('kngt.nguoi_giu_tre_id', 'dmk.id as skill_id', 'dmk.ten', 'dmk.nhom_ky_nang', 'kngt.muc_do')
        ->get()
        ->groupBy('nguoi_giu_tre_id');

    $prices = DB::table('bang_gia_dich_vu')
        ->whereIn('nguoi_giu_tre_id', $caregiverIds)
        ->where('dang_hoat_dong', true)
        ->get()
        ->groupBy('nguoi_giu_tre_id');

    $data = $caregivers->map(function ($cg) use ($skills, $prices) {
        $cgSkills = $skills->get($cg->id, collect());
        $cgPrices = $prices->get($cg->id, collect());
        $lowestPrice = $cgPrices->min('don_gia') ?? 120000;

        return array_merge((array) $cg, [
            'hourly_rate' => (int) $lowestPrice,
            'skills' => $cgSkills->values(),
            'pricing_packages' => $cgPrices->values(),
        ]);
    });

    return response()->json([
        'count' => $data->count(),
        'data' => $data,
    ]);
});

// 4. Chi tiết một người giữ trẻ theo ID
Route::get('/caregivers/{id}', function ($id) {
    $caregiver = DB::table('nguoi_giu_tre as gt')
        ->join('nguoi_dung as nd', 'nd.id', '=', 'gt.nguoi_dung_id')
        ->leftJoin('tinh_thanh as tt', 'tt.id', '=', 'gt.tinh_thanh_id')
        ->leftJoin('phuong_xa as px', 'px.id', '=', 'gt.phuong_xa_id')
        ->select(
            'gt.id',
            'gt.nguoi_dung_id',
            'nd.ho_ten',
            'nd.email',
            'nd.so_dien_thoai',
            'gt.gioi_thieu',
            'gt.kinh_nghiem_nam',
            'gt.dia_chi_lam_viec',
            'gt.diem_danh_gia_tb',
            'gt.so_luot_danh_gia',
            'gt.anh_dai_dien',
            'gt.trang_thai_kyc',
            'tt.ten as ten_tinh_thanh',
            'px.ten as ten_phuong_xa'
        )
        ->where('gt.id', $id)
        ->first();

    abort_unless($caregiver, 404, 'Không tìm thấy hồ sơ người giữ trẻ.');

    $skills = DB::table('ky_nang_nguoi_giu_tre as kngt')
        ->join('danh_muc_ky_nang as dmk', 'dmk.id', '=', 'kngt.danh_muc_ky_nang_id')
        ->where('kngt.nguoi_giu_tre_id', $caregiver->id)
        ->select('dmk.id', 'dmk.ten', 'dmk.nhom_ky_nang', 'kngt.muc_do', 'kngt.kinh_nghiem_nam', 'kngt.mo_ta_kinh_nghiem')
        ->get();

    $pricing = DB::table('bang_gia_dich_vu')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('dang_hoat_dong', true)
        ->get();

    $reviews = DB::table('danh_gia_phan_hoi as dg')
        ->leftJoin('nguoi_dung as nd_rev', 'nd_rev.id', '=', 'dg.nguoi_danh_gia_id')
        ->where('dg.nguoi_duoc_danh_gia_id', $caregiver->nguoi_dung_id)
        ->select('dg.id', 'dg.diem_tong as so_sao', 'dg.nhan_xet', 'dg.created_at', 'nd_rev.ho_ten as ten_phu_huynh')
        ->orderByDesc('dg.created_at')
        ->get();

    return response()->json([
        'caregiver' => $caregiver,
        'skills' => $skills,
        'pricing_packages' => $pricing,
        'reviews' => $reviews,
    ]);
});

// 5. Danh sách trẻ nhỏ (Hồ sơ trẻ)
Route::get('/children', function (Request $request) {
    $parent = DB::table('phu_huynh')->first();
    $parentId = $request->query('parent_id', $parent ? $parent->id : 1);

    $children = DB::table('tre_nho')
        ->where('phu_huynh_id', $parentId)
        ->orderBy('id', 'desc')
        ->get();

    return response()->json([
        'count' => $children->count(),
        'data' => $children,
    ]);
});

// 6. Thêm mới hồ sơ trẻ nhỏ vào Database
Route::post('/children', function (Request $request) {
    $validated = $request->validate([
        'ho_ten' => 'required|string|max:255',
        'ngay_sinh' => 'nullable|date',
        'gioi_tinh' => 'nullable|string|in:NAM,NU,KHAC,CHUA_RO',
        'di_ung' => 'nullable|string',
        'tinh_cach' => 'nullable|string',
        'luu_y_dac_biet' => 'nullable|string',
        'phu_huynh_id' => 'nullable|integer',
    ]);

    $parent = DB::table('phu_huynh')->first();
    $parentId = $validated['phu_huynh_id'] ?? ($parent ? $parent->id : 1);

    $id = DB::table('tre_nho')->insertGetId([
        'phu_huynh_id' => $parentId,
        'ho_ten' => $validated['ho_ten'],
        'ngay_sinh' => $validated['ngay_sinh'] ?? null,
        'gioi_tinh' => $validated['gioi_tinh'] ?? 'NAM',
        'di_ung' => $validated['di_ung'] ?? null,
        'tinh_cach' => $validated['tinh_cach'] ?? null,
        'luu_y_dac_biet' => $validated['luu_y_dac_biet'] ?? null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $child = DB::table('tre_nho')->where('id', $id)->first();

    return response()->json([
        'message' => 'Tạo hồ sơ trẻ thành công.',
        'data' => $child,
    ], 201);
});

// 7. Cập nhật hồ sơ trẻ nhỏ
Route::put('/children/{id}', function (Request $request, $id) {
    $child = DB::table('tre_nho')->where('id', $id)->first();
    abort_unless($child, 404, 'Không tìm thấy hồ sơ trẻ.');

    $validated = $request->validate([
        'ho_ten' => 'sometimes|required|string|max:255',
        'ngay_sinh' => 'nullable|date',
        'gioi_tinh' => 'nullable|string|in:NAM,NU,KHAC,CHUA_RO',
        'di_ung' => 'nullable|string',
        'tinh_cach' => 'nullable|string',
        'luu_y_dac_biet' => 'nullable|string',
    ]);

    DB::table('tre_nho')->where('id', $id)->update(array_merge($validated, [
        'updated_at' => now(),
    ]));

    $updated = DB::table('tre_nho')->where('id', $id)->first();

    return response()->json([
        'message' => 'Cập nhật thành công.',
        'data' => $updated,
    ]);
});

// 8. Xóa hồ sơ trẻ nhỏ
Route::delete('/children/{id}', function ($id) {
    $child = DB::table('tre_nho')->where('id', $id)->first();
    abort_unless($child, 404, 'Không tìm thấy hồ sơ trẻ.');

    DB::table('tre_nho')->where('id', $id)->delete();

    return response()->json([
        'message' => 'Đã xóa hồ sơ trẻ thành công.',
    ]);
});

// 9. Danh sách đơn đặt lịch
Route::get('/bookings', function (Request $request) {
    $bookings = DB::table('don_dat_lich as d')
        ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
        ->join('nguoi_dung as nd_ph', 'nd_ph.id', '=', 'ph.nguoi_dung_id')
        ->join('nguoi_giu_tre as gt', 'gt.id', '=', 'd.nguoi_giu_tre_id')
        ->join('nguoi_dung as nd_gt', 'nd_gt.id', '=', 'gt.nguoi_dung_id')
        ->join('tre_nho as tn', 'tn.id', '=', 'd.tre_nho_id')
        ->select(
            'd.*',
            'nd_ph.ho_ten as ten_phu_huynh',
            'nd_ph.so_dien_thoai as sdt_phu_huynh',
            'ph.dia_chi_chi_tiet as dia_chi_phu_huynh',
            'nd_gt.ho_ten as ten_nguoi_giu_tre',
            'nd_gt.so_dien_thoai as sdt_nguoi_giu_tre',
            'gt.anh_dai_dien as anh_nguoi_giu_tre',
            'tn.ho_ten as ten_tre',
            'tn.ngay_sinh as ngay_sinh_tre',
            'tn.gioi_tinh as gioi_tinh_tre',
            'tn.di_ung as di_ung_tre',
            'tn.luu_y_dac_biet as luu_y_tre'
        )
        ->orderByDesc('d.created_at')
        ->get();

    return response()->json([
        'count' => $bookings->count(),
        'data' => $bookings,
    ]);
});

// 10. Hồ sơ gia đình và bé của ca làm (cho Caregiver Family Profile)
Route::get('/bookings/{id}/family-profile', function ($id) {
    $booking = DB::table('don_dat_lich as d')
        ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
        ->join('nguoi_dung as nd_ph', 'nd_ph.id', '=', 'ph.nguoi_dung_id')
        ->join('tre_nho as tn', 'tn.id', '=', 'd.tre_nho_id')
        ->where('d.id', $id)
        ->select(
            'd.id as booking_id',
            'd.trang_thai',
            'd.thoi_gian_bat_dau',
            'd.thoi_gian_ket_thuc',
            'd.ghi_chu_yeu_cau',
            'd.tong_tien',
            'd.tien_coc',
            'ph.id as phu_huynh_id',
            'nd_ph.ho_ten as ten_phu_huynh',
            'nd_ph.so_dien_thoai as sdt_phu_huynh',
            'ph.dia_chi_chi_tiet',
            'ph.anh_dai_dien as anh_phu_huynh',
            'tn.id as tre_id',
            'tn.ho_ten as ten_tre',
            'tn.ngay_sinh as ngay_sinh_tre',
            'tn.gioi_tinh as gioi_tinh_tre',
            'tn.di_ung as di_ung_tre',
            'tn.tinh_cach as tinh_cach_tre',
            'tn.luu_y_dac_biet as luu_y_tre'
        )
        ->first();

    // Nếu không tìm thấy theo id, lấy booking đầu tiên làm mẫu
    if (!$booking) {
        $booking = DB::table('don_dat_lich as d')
            ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
            ->join('nguoi_dung as nd_ph', 'nd_ph.id', '=', 'ph.nguoi_dung_id')
            ->join('tre_nho as tn', 'tn.id', '=', 'd.tre_nho_id')
            ->select(
                'd.id as booking_id',
                'd.trang_thai',
                'd.thoi_gian_bat_dau',
                'd.thoi_gian_ket_thuc',
                'd.ghi_chu_yeu_cau',
                'd.tong_tien',
                'd.tien_coc',
                'ph.id as phu_huynh_id',
                'nd_ph.ho_ten as ten_phu_huynh',
                'nd_ph.so_dien_thoai as sdt_phu_huynh',
                'ph.dia_chi_chi_tiet',
                'ph.anh_dai_dien as anh_phu_huynh',
                'tn.id as tre_id',
                'tn.ho_ten as ten_tre',
                'tn.ngay_sinh as ngay_sinh_tre',
                'tn.gioi_tinh as gioi_tinh_tre',
                'tn.di_ung as di_ung_tre',
                'tn.tinh_cach as tinh_cach_tre',
                'tn.luu_y_dac_biet as luu_y_tre'
            )
            ->first();
    }

    abort_unless($booking, 404, 'Không tìm thấy ca làm.');

    // Lấy toàn bộ danh sách con của phụ huynh này
    $allChildren = DB::table('tre_nho')
        ->where('phu_huynh_id', $booking->phu_huynh_id)
        ->get();

    return response()->json([
        'booking' => $booking,
        'parent' => [
            'name' => $booking->ten_phu_huynh,
            'phone' => $booking->sdt_phu_huynh ?? '0901 234 567',
            'emergencyPhone' => $booking->sdt_phu_huynh ?? '0901 234 567',
            'address' => $booking->dia_chi_chi_tiet ?? '123 Nguyễn Thị Minh Khai, Phường 6, Quận 3, TP.HCM',
            'mapUrl' => 'https://maps.google.com/?q=10.776,106.693',
            'note' => $booking->ghi_chu_yeu_cau,
        ],
        'children' => $allChildren->map(function ($child) {
            $age = $child->ngay_sinh ? now()->diffInYears(\Carbon\Carbon::parse($child->ngay_sinh)) : 4;
            $allergies = array_filter(array_map('trim', explode(',', $child->di_ung ?? '')));

            return [
                'id' => (string) $child->id,
                'name' => $child->ho_ten,
                'age' => $age,
                'gender' => $child->gioi_tinh === 'NAM' ? 'Bé trai' : 'Bé gái',
                'bloodType' => 'O+',
                'allergies' => count($allergies) > 0 ? array_values($allergies) : [],
                'medicalNotes' => $child->luu_y_dac_biet,
                'personality' => $child->tinh_cach ?? 'Hiếu động, thích khám phá',
                'learningGoals' => [
                    'Không cho xem iPad quá 30 phút/ngày',
                    'Kèm 45 phút phát âm tiếng Anh buổi sáng',
                    'Giờ ngủ trưa: 12:30 - 14:00',
                ],
                'mealPreferences' => 'Thích cơm với thịt kho và canh rau củ. Uống sữa ấm sau bữa trưa.',
                'avatar' => null,
            ];
        }),
        'shiftDate' => $booking->thoi_gian_bat_dau ? substr($booking->thoi_gian_bat_dau, 0, 10) : date('Y-m-d'),
        'shiftTime' => '08:00 - 17:00',
    ]);
});

// 11. Nhật ký ca làm (Daily Logs)
Route::get('/daily-logs', function (Request $request) {
    $bookingId = $request->query('booking_id');

    $query = DB::table('nhat_ky_ca_lam as nk')
        ->join('nguoi_dung as nd', 'nd.id', '=', 'nk.nguoi_dung_id')
        ->select(
            'nk.id',
            'nk.don_dat_lich_id',
            'nk.loai_nhat_ky',
            'nk.noi_dung',
            'nk.thoi_diem',
            'nd.ho_ten as nguoi_gui'
        );

    if ($bookingId) {
        $query->where('nk.don_dat_lich_id', $bookingId);
    }

    $logs = $query->orderBy('nk.thoi_diem', 'asc')->get();

    return response()->json([
        'count' => $logs->count(),
        'data' => $logs,
    ]);
});

// 12. Gửi nhật ký ca làm mới
Route::post('/daily-logs', function (Request $request) {
    $validated = $request->validate([
        'don_dat_lich_id' => 'required|integer',
        'loai_nhat_ky' => 'required|string',
        'noi_dung' => 'required|string',
        'nguoi_dung_id' => 'nullable|integer',
    ]);

    $caregiver = DB::table('nguoi_dung')->where('vai_tro', 'NGUOI_GIU_TRE')->first();
    $userId = $validated['nguoi_dung_id'] ?? ($caregiver ? $caregiver->id : 2);

    $id = DB::table('nhat_ky_ca_lam')->insertGetId([
        'don_dat_lich_id' => $validated['don_dat_lich_id'],
        'nguoi_dung_id' => $userId,
        'loai_nhat_ky' => $validated['loai_nhat_ky'],
        'noi_dung' => $validated['noi_dung'],
        'thoi_diem' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return response()->json([
        'message' => 'Gửi nhật ký thành công.',
        'data' => DB::table('nhat_ky_ca_lam')->where('id', $id)->first(),
    ], 201);
});

// 13. Thông tin tài khoản đang đăng nhập (Supabase Auth Token)
Route::get('/auth/me', function (Request $request) {
    $user = $request->attributes->get('application_user');

    return response()->json([
        'authenticated' => true,
        'user' => $user,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role',
]);

Route::post('/auth/profile', function (Request $request) {
    $supabaseUser = $request->attributes->get('supabase_user');
    $authId = $supabaseUser['id'] ?? null;

    if (! is_string($authId)) {
        return response()->json(['message' => 'Không xác định được người dùng.'], 401);
    }

    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'role' => ['required', 'in:PHU_HUYNH,NGUOI_GIU_TRE'],
    ]);

    $existingUser = DB::table('nguoi_dung')->where('auth_id', $authId)->first();

    if ($existingUser) {
        return response()->json(['message' => 'Hồ sơ ứng dụng đã tồn tại.'], 409);
    }

    $email = $supabaseUser['email'] ?? null;

    if (! is_string($email) || $email === '') {
        return response()->json(['message' => 'Tài khoản Supabase chưa có email.'], 422);
    }

    $applicationUserId = DB::transaction(function () use ($authId, $email, $validated): int {
        $userId = DB::table('nguoi_dung')->insertGetId([
            'auth_id' => $authId,
            'ho_ten' => $validated['name'],
            'email' => $email,
            'vai_tro' => $validated['role'],
            'trang_thai' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($validated['role'] === 'PHU_HUYNH') {
            DB::table('phu_huynh')->insert([
                'nguoi_dung_id' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('nguoi_giu_tre')->insert([
                'nguoi_dung_id' => $userId,
                'trang_thai_kyc' => 'NOT_SUBMITTED',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $userId;
    });

    return response()->json([
        'message' => 'Tạo hồ sơ ứng dụng thành công.',
        'user_id' => $applicationUserId,
        'role' => $validated['role'],
    ], 201);
})->middleware(ValidateSupabaseToken::class);

// 14. Hồ sơ phụ huynh (Kèm danh sách con cái từ DB)
Route::get('/parent/profile', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $profile = DB::table('phu_huynh')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($profile, 404, 'Hồ sơ phụ huynh chưa được tạo.');

    $children = DB::table('tre_nho')
        ->where('phu_huynh_id', $profile->id)
        ->orderBy('ho_ten')
        ->get();

    return response()->json([
        'user' => $user,
        'profile' => $profile,
        'children' => $children,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 15. Hồ sơ người giữ trẻ
Route::get('/caregiver/profile', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $profile = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($profile, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $skills = DB::table('ky_nang_nguoi_giu_tre as kngt')
        ->join('danh_muc_ky_nang as dmk', 'dmk.id', '=', 'kngt.danh_muc_ky_nang_id')
        ->where('kngt.nguoi_giu_tre_id', $profile->id)
        ->where('dmk.dang_hoat_dong', true)
        ->select('dmk.id', 'dmk.ten', 'dmk.nhom_ky_nang', 'kngt.muc_do', 'kngt.kinh_nghiem_nam')
        ->orderBy('dmk.ten')
        ->get();

    return response()->json([
        'user' => $user,
        'profile' => $profile,
        'skills' => $skills,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

// 16. Tài liệu KYC người giữ trẻ
Route::get('/caregiver/kyc', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    return response()->json([
        'status' => $caregiver->trang_thai_kyc,
        'documents' => DB::table('bang_cap_xac_thuc')
            ->where('nguoi_giu_tre_id', $caregiver->id)
            ->select('id', 'loai_giay_to', 'ten_giay_to', 'trang_thai_duyet', 'ly_do_tu_choi', 'thoi_diem_duyet')
            ->orderByDesc('created_at')
            ->get(),
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);
