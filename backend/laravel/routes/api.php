<?php

use App\Http\Middleware\ValidateSupabaseToken;
use App\Services\BookingAddress;
use App\Services\BookingExpiryService;
use App\Services\BusinessTime;
use App\Services\PhoneNumber;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// 1. Kiểm tra trạng thái backend
Route::get('/health', function () {
    try {
        DB::connection()->select('select 1');
    } catch (QueryException $exception) {
        Log::error('Database health check failed.', [
            'message' => $exception->getMessage(),
        ]);

        return response()->json([
            'status' => 'degraded',
            'message' => 'Backend API is running, but the database is unavailable.',
            'database' => 'disconnected',
        ], 503);
    }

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

Route::get('/locations/provinces', function () {
    return response()->json([
        'data' => DB::table('tinh_thanh')
            ->where('dang_hoat_dong', true)
            ->orderBy('ten')
            ->get(['id', 'ten']),
    ]);
});

Route::get('/locations/wards', function (Request $request) {
    $validated = $request->validate([
        'province_id' => ['required', 'integer', 'exists:tinh_thanh,id'],
    ]);

    return response()->json([
        'data' => DB::table('phuong_xa')
            ->where('tinh_thanh_id', $validated['province_id'])
            ->where('dang_hoat_dong', true)
            ->orderBy('ten')
            ->get(['id', 'ten']),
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
        $lowestPrice = $cgPrices->min('don_gia');

        return array_merge((array) $cg, [
            'hourly_rate' => $lowestPrice === null ? null : (int) $lowestPrice,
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
        ->where('nd.vai_tro', 'NGUOI_GIU_TRE')
        ->where('nd.trang_thai', 'ACTIVE')
        ->where('gt.trang_thai_kyc', 'VERIFIED')
        ->first();

    abort_unless($caregiver, 404, 'Không tìm thấy hồ sơ người giữ trẻ.');

    // Lịch rảnh hằng tuần đang hiệu lực (thứ 1 = Thứ Hai ... 7 = Chủ Nhật),
    // để phụ huynh chọn giờ phù hợp trước khi gửi yêu cầu.
    $today = now(BusinessTime::timezone())->toDateString();
    $weeklyAvailability = DB::table('lich_ranh_hang_tuan')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('dang_hoat_dong', true)
        ->where(function ($query) use ($today) {
            $query->whereNull('ngay_hieu_luc_den')
                ->orWhereDate('ngay_hieu_luc_den', '>=', $today);
        })
        ->orderBy('thu_trong_tuan')
        ->orderBy('gio_bat_dau')
        ->get(['thu_trong_tuan', 'gio_bat_dau', 'gio_ket_thuc', 'ngay_hieu_luc_tu', 'ngay_hieu_luc_den'])
        ->map(fn ($slot) => [
            'day' => (int) $slot->thu_trong_tuan,
            'start' => substr((string) $slot->gio_bat_dau, 0, 5),
            'end' => substr((string) $slot->gio_ket_thuc, 0, 5),
            'valid_from' => $slot->ngay_hieu_luc_tu,
            'valid_to' => $slot->ngay_hieu_luc_den,
        ])
        ->values();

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
        'weekly_availability' => $weeklyAvailability,
    ]);
});

// 5. Danh sách trẻ nhỏ (Hồ sơ trẻ)
Route::get('/children', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $parent = DB::table('phu_huynh')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($parent, 404, 'Hồ sơ phụ huynh chưa được tạo.');

    $children = DB::table('tre_nho')
        ->where('phu_huynh_id', $parent->id)
        ->orderBy('id', 'desc')
        ->get();

    return response()->json([
        'count' => $children->count(),
        'data' => $children,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 6. Thêm mới hồ sơ trẻ nhỏ vào Database
Route::post('/children', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $parent = DB::table('phu_huynh')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($parent, 404, 'Hồ sơ phụ huynh chưa được tạo.');

    $validated = $request->validate([
        'ho_ten' => 'required|string|max:255',
        'ngay_sinh' => 'nullable|date',
        'gioi_tinh' => 'nullable|string|in:NAM,NU,KHAC,CHUA_RO',
        'di_ung' => 'nullable|string',
        'tinh_cach' => 'nullable|string',
        'luu_y_dac_biet' => 'nullable|string',
    ]);

    $id = DB::table('tre_nho')->insertGetId([
        'phu_huynh_id' => $parent->id,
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
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 7. Cập nhật hồ sơ trẻ nhỏ
Route::put('/children/{id}', function (Request $request, $id) {
    $user = $request->attributes->get('application_user');
    $child = DB::table('tre_nho as tn')
        ->join('phu_huynh as ph', 'ph.id', '=', 'tn.phu_huynh_id')
        ->where('tn.id', $id)
        ->where('ph.nguoi_dung_id', $user->id)
        ->select('tn.*')
        ->first();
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
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 8. Xóa hồ sơ trẻ nhỏ
Route::delete('/children/{id}', function ($id) {
    $request = request();
    $user = $request->attributes->get('application_user');
    $child = DB::table('tre_nho as tn')
        ->join('phu_huynh as ph', 'ph.id', '=', 'tn.phu_huynh_id')
        ->where('tn.id', $id)
        ->where('ph.nguoi_dung_id', $user->id)
        ->select('tn.*')
        ->first();
    abort_unless($child, 404, 'Không tìm thấy hồ sơ trẻ.');

    DB::table('tre_nho')->where('id', $id)->delete();

    return response()->json([
        'message' => 'Đã xóa hồ sơ trẻ thành công.',
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 9. Danh sách đơn đặt lịch
Route::get('/bookings', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $bookings = DB::table('don_dat_lich as d')
        ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
        ->join('nguoi_dung as nd_ph', 'nd_ph.id', '=', 'ph.nguoi_dung_id')
        ->join('nguoi_giu_tre as gt', 'gt.id', '=', 'd.nguoi_giu_tre_id')
        ->join('nguoi_dung as nd_gt', 'nd_gt.id', '=', 'gt.nguoi_dung_id')
        ->join('tre_nho as tn', 'tn.id', '=', 'd.tre_nho_id')
        ->when(
            $user->vai_tro === 'PHU_HUYNH',
            fn ($query) => $query->where('ph.nguoi_dung_id', $user->id),
            fn ($query) => $query->where('gt.nguoi_dung_id', $user->id),
        )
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

    // Giao dịch cọc mới nhất của từng đơn.
    $deposits = DB::table('giao_dich_thanh_toan')
        ->whereIn('don_dat_lich_id', $bookings->pluck('id'))
        ->where('loai_giao_dich', 'DAT_COC')
        ->orderByDesc('id')
        ->get(['don_dat_lich_id', 'trang_thai', 'so_tien'])
        ->unique('don_dat_lich_id')
        ->keyBy('don_dat_lich_id');

    $bookings = $bookings->map(function ($booking) use ($deposits) {
        $deposit = $deposits->get($booking->id);
        $booking->trang_thai_coc = $deposit?->trang_thai;
        $booking->noi_dung_chuyen_khoan = 'COC ' . $booking->id;
        $booking->dia_chi_cham_soc = BookingAddress::resolve($booking, $booking->dia_chi_phu_huynh ?? null);

        return $booking;
    });

    $response = [
        'count' => $bookings->count(),
        'data' => $bookings,
    ];

    if ($user->vai_tro === 'PHU_HUYNH') {
        $response['payment_account'] = [
            'bank_name' => config('services.booking_payment.bank_name'),
            'account_number' => config('services.booking_payment.account_number'),
            'account_name' => config('services.booking_payment.account_name'),
        ];
    }

    return response()->json($response);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH,NGUOI_GIU_TRE',
]);

// 9b. Phụ huynh tạo yêu cầu đặt lịch và giao dịch cọc chờ đối soát
Route::post('/bookings', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $validated = $request->validate([
        'nguoi_giu_tre_id' => 'required|integer|min:1',
        'tre_nho_id' => 'required|integer|min:1',
        'bang_gia_dich_vu_id' => 'required|integer|min:1',
        'thoi_gian_bat_dau' => 'required|date',
        'thoi_gian_ket_thuc' => 'required|date',
        'ghi_chu_yeu_cau' => 'nullable|string|max:5000',
        'dia_chi_cham_soc' => 'nullable|string|max:255',
    ]);

    $parent = DB::table('phu_huynh')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($parent, 404, 'Hồ sơ phụ huynh chưa được tạo.');

    // Giờ nhập không kèm múi giờ được hiểu là giờ Việt Nam (xem BusinessTime).
    $start = BusinessTime::parseInput($validated['thoi_gian_bat_dau']);
    $end = BusinessTime::parseInput($validated['thoi_gian_ket_thuc']);
    abort_if($end->lessThanOrEqualTo($start), 422, 'Thời gian kết thúc phải sau thời gian bắt đầu.');
    abort_if($start->isPast(), 422, 'Không thể đặt ca trong quá khứ.');
    abort_unless($start->isSameDay($end), 422, 'Ca làm phải bắt đầu và kết thúc trong cùng một ngày.');

    // Địa chỉ chăm sóc của ca này; không gửi thì dùng địa chỉ trong hồ sơ phụ huynh.
    $careAddress = BookingAddress::normalize($validated['dia_chi_cham_soc'] ?? null)
        ?? BookingAddress::normalize($parent->dia_chi_chi_tiet ?? null);
    abort_unless($careAddress, 422, 'Vui lòng nhập địa chỉ chăm sóc trẻ.');

    $bookingNote = $validated['ghi_chu_yeu_cau'] ?? null;
    $addressColumns = ['dia_chi_cham_soc' => $careAddress];
    if (! BookingAddress::columnExists()) {
        // Dự phòng khi migration chưa chạy: giữ địa chỉ ở dòng đầu ghi chú như cách cũ.
        $addressColumns = [];
        $bookingNote = trim(BookingAddress::NOTE_PREFIX . $careAddress . "\n" . ($bookingNote ?? ''));
    }

    $child = DB::table('tre_nho')
        ->where('id', $validated['tre_nho_id'])
        ->where('phu_huynh_id', $parent->id)
        ->first();
    abort_unless($child, 404, 'Không tìm thấy hồ sơ trẻ thuộc tài khoản.');

    $caregiver = DB::table('nguoi_giu_tre as gt')
        ->join('nguoi_dung as nd', 'nd.id', '=', 'gt.nguoi_dung_id')
        ->where('gt.id', $validated['nguoi_giu_tre_id'])
        ->where('nd.vai_tro', 'NGUOI_GIU_TRE')
        ->where('nd.trang_thai', 'ACTIVE')
        ->where('gt.trang_thai_kyc', 'VERIFIED')
        ->select('gt.*')
        ->first();
    abort_unless($caregiver, 404, 'Người giữ trẻ chưa sẵn sàng nhận đặt lịch.');

    $price = DB::table('bang_gia_dich_vu')
        ->where('id', $validated['bang_gia_dich_vu_id'])
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('dang_hoat_dong', true)
        ->first();
    abort_unless($price, 422, 'Gói dịch vụ không hợp lệ hoặc đã ngừng hoạt động.');

    // Lịch rảnh được lưu thành nhiều ô liền nhau (VD 08:00-10:00, 10:00-12:00).
    // Ca làm hợp lệ khi các ô rảnh nối tiếp nhau phủ kín [giờ bắt đầu, giờ kết thúc].
    $availableSlots = DB::table('lich_ranh_hang_tuan')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('thu_trong_tuan', $start->dayOfWeekIso)
        ->where('dang_hoat_dong', true)
        ->where('gio_ket_thuc', '>', $start->format('H:i:s'))
        ->where('gio_bat_dau', '<', $end->format('H:i:s'))
        ->where(function ($query) use ($start) {
            $query->whereNull('ngay_hieu_luc_tu')
                ->orWhereDate('ngay_hieu_luc_tu', '<=', $start->toDateString());
        })
        ->where(function ($query) use ($start) {
            $query->whereNull('ngay_hieu_luc_den')
                ->orWhereDate('ngay_hieu_luc_den', '>=', $start->toDateString());
        })
        ->orderBy('gio_bat_dau')
        ->get(['gio_bat_dau', 'gio_ket_thuc']);

    $coveredUntil = $start->format('H:i:s');
    foreach ($availableSlots as $slot) {
        if ($slot->gio_bat_dau > $coveredUntil) {
            break; // Có khoảng trống giữa các ô rảnh.
        }
        if ($slot->gio_ket_thuc > $coveredUntil) {
            $coveredUntil = $slot->gio_ket_thuc;
        }
    }
    abort_unless(
        $coveredUntil >= $end->format('H:i:s'),
        422,
        'Người giữ trẻ chưa mở lịch rảnh cho toàn bộ khung giờ này.'
    );

    $hasLeave = DB::table('lich_nghi_dot_xuat')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($end))
        ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($start))
        ->exists();
    abort_if($hasLeave, 409, 'Khung giờ này đang nằm trong lịch nghỉ của người giữ trẻ.');

    $overlap = DB::table('don_dat_lich')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'WAITING_PARENT_CONFIRMATION'])
        ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($end))
        ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($start))
        ->exists();
    abort_if($overlap, 409, 'Khung giờ này đã có ca được xác nhận.');

    $quantity = $price->don_vi_tinh === 'THEO_GIO'
        ? round($start->diffInMinutes($end) / 60, 2)
        : 1;
    abort_if($quantity <= 0, 422, 'Thời lượng đặt lịch không hợp lệ.');

    $total = (int) round($quantity * (float) $price->don_gia);
    $depositRate = 30;
    $deposit = (int) round($total * $depositRate / 100);
    $bookingId = null;

    DB::transaction(function () use (
        &$bookingId,
        $parent,
        $caregiver,
        $child,
        $price,
        $validated,
        $start,
        $end,
        $quantity,
        $total,
        $depositRate,
        $deposit,
        $user,
        $bookingNote,
        $addressColumns
    ): void {
        $bookingId = DB::table('don_dat_lich')->insertGetId($addressColumns + [
            'phu_huynh_id' => $parent->id,
            'nguoi_giu_tre_id' => $caregiver->id,
            'tre_nho_id' => $child->id,
            'bang_gia_dich_vu_id' => $price->id,
            'trang_thai' => 'PENDING',
            'thoi_gian_bat_dau' => BusinessTime::toDb($start),
            'thoi_gian_ket_thuc' => BusinessTime::toDb($end),
            'ghi_chu_yeu_cau' => $bookingNote,
            'ten_goi_dich_vu_snapshot' => $price->ten_goi_dich_vu,
            'loai_dich_vu_snapshot' => $price->loai_dich_vu,
            'don_vi_tinh_snapshot' => $price->don_vi_tinh,
            'don_gia_snapshot' => $price->don_gia,
            'so_luong_tinh_tien' => $quantity,
            'tong_tien' => $total,
            'ty_le_coc' => $depositRate,
            'tien_coc' => $deposit,
            'han_thanh_toan_coc' => now()->addHours(24),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lich_su_trang_thai_don')->insert([
            'don_dat_lich_id' => $bookingId,
            'trang_thai_cu' => null,
            'trang_thai_moi' => 'PENDING',
            'loai_tac_nhan' => 'USER',
            'nguoi_dung_id' => $user->id,
            'ly_do' => 'Phụ huynh tạo yêu cầu đặt lịch.',
            'created_at' => now(),
        ]);

        DB::table('giao_dich_thanh_toan')->insert([
            'don_dat_lich_id' => $bookingId,
            'nguoi_thanh_toan_id' => $user->id,
            'loai_giao_dich' => 'DAT_COC',
            'nha_cung_cap' => 'QR_WEBHOOK',
            'ma_giao_dich_noi_bo' => 'DEP-' . Str::upper(Str::random(20)),
            'so_tien' => $deposit,
            'don_vi_tien' => 'VND',
            'trang_thai' => 'PENDING',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    return response()->json([
        'message' => 'Đã tạo yêu cầu đặt lịch. Vui lòng chuyển khoản cọc để hệ thống đối soát.',
        'booking_id' => $bookingId,
        'payment' => [
            'amount' => $deposit,
            'status' => 'PENDING',
            'bank_name' => config('services.booking_payment.bank_name'),
            'account_number' => config('services.booking_payment.account_number'),
            'account_name' => config('services.booking_payment.account_name'),
            'transfer_content' => 'COC ' . $bookingId,
        ],
    ], 201);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 9d. Phụ huynh hủy yêu cầu đặt lịch (khi chưa xác nhận cọc)
Route::patch('/bookings/{id}/cancel', function (Request $request, $id) {
    $user = $request->attributes->get('application_user');
    $validated = $request->validate([
        'reason' => 'nullable|string|max:500',
    ]);

    $parent = DB::table('phu_huynh')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($parent, 404, 'Hồ sơ phụ huynh chưa được tạo.');

    $booking = DB::transaction(function () use ($id, $parent, $validated, $user) {
        $booking = DB::table('don_dat_lich')
            ->where('id', $id)
            ->where('phu_huynh_id', $parent->id)
            ->lockForUpdate()
            ->first();
        abort_unless($booking, 404, 'Không tìm thấy yêu cầu đặt lịch.');
        // Đơn đã xác nhận cọc (CONFIRMED) trở đi cần quy trình hoàn tiền, chưa hỗ trợ hủy trực tiếp.
        abort_unless(
            in_array($booking->trang_thai, ['PENDING', 'ACCEPTED'], true),
            409,
            'Chỉ có thể hủy đơn đang chờ xác nhận hoặc chưa thanh toán cọc.'
        );

        $reason = $validated['reason'] ?? 'Phụ huynh hủy yêu cầu đặt lịch.';

        DB::table('don_dat_lich')
            ->where('id', $booking->id)
            ->update([
                'trang_thai' => 'CANCELLED',
                'updated_at' => now(),
            ]);

        DB::table('lich_su_trang_thai_don')->insert([
            'don_dat_lich_id' => $booking->id,
            'trang_thai_cu' => $booking->trang_thai,
            'trang_thai_moi' => 'CANCELLED',
            'loai_tac_nhan' => 'USER',
            'nguoi_dung_id' => $user->id,
            'ly_do' => $reason,
            'created_at' => now(),
        ]);

        // Hủy giao dịch cọc chưa thanh toán để không bị đối soát nhầm.
        DB::table('giao_dich_thanh_toan')
            ->where('don_dat_lich_id', $booking->id)
            ->where('loai_giao_dich', 'DAT_COC')
            ->where('trang_thai', 'PENDING')
            ->update([
                'trang_thai' => 'CANCELLED',
                'updated_at' => now(),
            ]);

        return DB::table('don_dat_lich')->where('id', $booking->id)->first();
    });

    return response()->json([
        'message' => 'Đã hủy yêu cầu đặt lịch.',
        'data' => $booking,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH',
]);

// 9c. Người giữ trẻ chấp nhận hoặc từ chối yêu cầu đặt lịch
Route::patch('/bookings/{id}/status', function (Request $request, $id) {
    $user = $request->attributes->get('application_user');
    $validated = $request->validate([
        'status' => 'required|string|in:ACCEPTED,REJECTED',
        'reason' => 'nullable|string|max:500',
    ]);

    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $booking = DB::transaction(function () use ($id, $caregiver, $validated, $user) {
        $booking = DB::table('don_dat_lich')
            ->where('id', $id)
            ->where('nguoi_giu_tre_id', $caregiver->id)
            ->lockForUpdate()
            ->first();
        abort_unless($booking, 404, 'Không tìm thấy yêu cầu đặt lịch.');
        abort_if($booking->trang_thai !== 'PENDING', 409, 'Yêu cầu đặt lịch đã được xử lý trước đó.');
        abort_if(
            $validated['status'] === 'ACCEPTED' && BookingExpiryService::isExpired($booking),
            409,
            'Yêu cầu đã quá hạn thanh toán cọc và sẽ được hệ thống tự hủy.'
        );
        abort_if(
            $validated['status'] === 'ACCEPTED' && BusinessTime::toLocal($booking->thoi_gian_bat_dau)->isPast(),
            409,
            'Ca làm này đã qua thời gian bắt đầu, không thể chấp nhận.'
        );

        if ($validated['status'] === 'ACCEPTED') {
            $overlap = DB::table('don_dat_lich')
                ->where('nguoi_giu_tre_id', $caregiver->id)
                ->where('id', '!=', $booking->id)
                ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'WAITING_PARENT_CONFIRMATION'])
                ->where('thoi_gian_bat_dau', '<', $booking->thoi_gian_ket_thuc)
                ->where('thoi_gian_ket_thuc', '>', $booking->thoi_gian_bat_dau)
                ->exists();
            abort_if($overlap, 409, 'Khung giờ này đã bị trùng với ca đã xác nhận.');
        }

        DB::table('don_dat_lich')
            ->where('id', $booking->id)
            ->update([
                'trang_thai' => $validated['status'],
                'ly_do_tu_choi' => $validated['status'] === 'REJECTED'
                    ? ($validated['reason'] ?? 'Người giữ trẻ từ chối yêu cầu.')
                    : null,
                'updated_at' => now(),
            ]);

        DB::table('lich_su_trang_thai_don')->insert([
            'don_dat_lich_id' => $booking->id,
            'trang_thai_cu' => $booking->trang_thai,
            'trang_thai_moi' => $validated['status'],
            'loai_tac_nhan' => 'USER',
            'nguoi_dung_id' => $user->id,
            'ly_do' => $validated['reason'] ?? null,
            'created_at' => now(),
        ]);

        return DB::table('don_dat_lich')->where('id', $booking->id)->first();
    });

    return response()->json([
        'message' => $validated['status'] === 'ACCEPTED'
            ? 'Đã chấp nhận yêu cầu đặt lịch.'
            : 'Đã từ chối yêu cầu đặt lịch.',
        'data' => $booking,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

// 10. Hồ sơ gia đình và bé của ca làm (cho Caregiver Family Profile)
Route::get('/bookings/{id}/family-profile', function ($id) {
    $request = request();
    $user = $request->attributes->get('application_user');
    $booking = DB::table('don_dat_lich as d')
        ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
        ->join('nguoi_giu_tre as gt', 'gt.id', '=', 'd.nguoi_giu_tre_id')
        ->join('nguoi_dung as nd_ph', 'nd_ph.id', '=', 'ph.nguoi_dung_id')
        ->where('d.id', $id)
        ->where('gt.nguoi_dung_id', $user->id)
        ->select(
            'd.id as booking_id',
            'd.tre_nho_id',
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
        )
        ->first();

    abort_unless($booking, 404, 'Không tìm thấy ca làm.');

    if (BookingAddress::columnExists()) {
        $booking->dia_chi_cham_soc = DB::table('don_dat_lich')
            ->where('id', $booking->booking_id)
            ->value('dia_chi_cham_soc');
    }
    $careAddress = BookingAddress::resolve($booking, $booking->dia_chi_chi_tiet);

    // Chỉ trả về bé được đặt lịch trong ca này, để người giữ trẻ luôn thấy
    // đúng cảnh báo dị ứng / lưu ý y tế của bé mình chăm sóc.
    $allChildren = DB::table('tre_nho')
        ->where('id', $booking->tre_nho_id)
        ->where('phu_huynh_id', $booking->phu_huynh_id)
        ->select(
            'id',
            'ho_ten',
            'ngay_sinh',
            'gioi_tinh',
            'di_ung',
            'tinh_cach',
            'luu_y_dac_biet'
        )
        ->get();

    $shiftStartAt = $booking->thoi_gian_bat_dau
        ? BusinessTime::toLocal($booking->thoi_gian_bat_dau)
        : null;
    $shiftStart = $shiftStartAt?->format('H:i');
    $shiftEnd = $booking->thoi_gian_ket_thuc
        ? BusinessTime::toLocal($booking->thoi_gian_ket_thuc)->format('H:i')
        : null;

    return response()->json([
        'booking' => $booking,
        'parent' => [
            'name' => $booking->ten_phu_huynh,
            'phone' => $booking->sdt_phu_huynh,
            'emergencyPhone' => $booking->sdt_phu_huynh,
            'address' => $careAddress,
            'mapUrl' => BookingAddress::mapUrl($careAddress),
            'note' => $booking->ghi_chu_yeu_cau,
        ],
        'children' => $allChildren->map(function ($child) {
            $age = $child->ngay_sinh
                ? (int) Carbon::parse($child->ngay_sinh)->diffInYears(now())
                : null;
            $allergies = array_filter(array_map('trim', explode(',', $child->di_ung ?? '')));

            return [
                'id' => (string) $child->id,
                'name' => $child->ho_ten,
                'age' => $age,
                'gender' => $child->gioi_tinh === 'NAM'
                    ? 'Bé trai'
                    : ($child->gioi_tinh === 'NU' ? 'Bé gái' : null),
                'bloodType' => null,
                'allergies' => count($allergies) > 0 ? array_values($allergies) : [],
                'medicalNotes' => $child->luu_y_dac_biet,
                'personality' => $child->tinh_cach,
                'learningGoals' => [],
                'mealPreferences' => null,
                'avatar' => null,
            ];
        }),
        'shiftDate' => $shiftStartAt?->toDateString(),
        'shiftTime' => $shiftStart && $shiftEnd
            ? "{$shiftStart} - {$shiftEnd}"
            : ($shiftStart ?? $shiftEnd),
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

// 11. Nhật ký ca làm (Daily Logs)
Route::get('/daily-logs', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $bookingId = $request->query('booking_id');

    $query = DB::table('nhat_ky_ca_lam as nk')
        ->join('don_dat_lich as d', 'd.id', '=', 'nk.don_dat_lich_id')
        ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
        ->join('nguoi_giu_tre as gt', 'gt.id', '=', 'd.nguoi_giu_tre_id')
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

    if ($user->vai_tro === 'PHU_HUYNH') {
        $query->where('ph.nguoi_dung_id', $user->id);
    } else {
        $query->where('gt.nguoi_dung_id', $user->id);
    }

    $logs = $query->orderBy('nk.thoi_diem', 'asc')->get();

    return response()->json([
        'count' => $logs->count(),
        'data' => $logs,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH,NGUOI_GIU_TRE',
]);

// 12. Gửi nhật ký ca làm mới
Route::post('/daily-logs', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $validated = $request->validate([
        'don_dat_lich_id' => 'required|integer',
        'loai_nhat_ky' => 'required|string|in:BAT_DAU_CA,CAP_NHAT,AN_UONG,HOC_TAP,SUC_KHOE,KET_THUC_CA,KHAC',
        'noi_dung' => 'required|string|max:5000',
    ]);

    $booking = DB::table('don_dat_lich as d')
        ->join('nguoi_giu_tre as gt', 'gt.id', '=', 'd.nguoi_giu_tre_id')
        ->where('d.id', $validated['don_dat_lich_id'])
        ->where('gt.nguoi_dung_id', $user->id)
        ->select('d.id', 'd.trang_thai')
        ->first();
    abort_unless($booking, 404, 'Không tìm thấy ca làm thuộc tài khoản.');
    // Chỉ ghi nhật ký cho ca đã được nhận; không ghi cho đơn chờ / từ chối / hủy / đã hoàn tất.
    abort_unless(
        in_array($booking->trang_thai, ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS'], true),
        409,
        'Chỉ có thể ghi nhật ký cho ca làm đã được nhận và chưa kết thúc.'
    );

    $id = DB::table('nhat_ky_ca_lam')->insertGetId([
        'don_dat_lich_id' => $validated['don_dat_lich_id'],
        'nguoi_dung_id' => $user->id,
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
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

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
        // Cho phép dài hơn cột DB vì còn được chuẩn hóa (bỏ khoảng trắng, dấu chấm...) bên dưới.
        'so_dien_thoai' => ['nullable', 'string', 'max:30'],
    ]);

    $existingUser = DB::table('nguoi_dung')->where('auth_id', $authId)->first();

    if ($existingUser) {
        return response()->json(['message' => 'Hồ sơ ứng dụng đã tồn tại.'], 409);
    }

    $email = $supabaseUser['email'] ?? null;

    if (! is_string($email) || $email === '') {
        return response()->json(['message' => 'Tài khoản Supabase chưa có email.'], 422);
    }

    if (DB::table('nguoi_dung')->where('email', $email)->exists()) {
        return response()->json([
            'message' => 'Email này đã gắn với một hồ sơ khác. Vui lòng liên hệ quản trị viên.',
        ], 422); // Không dùng 409: frontend hiểu 409 là "hồ sơ của chính mình đã tồn tại".
    }

    // Số điện thoại lấy từ form đăng ký. Nếu sai định dạng hoặc đã có người dùng thì
    // vẫn tạo hồ sơ (không chặn tài khoản ở bước này) nhưng bỏ trống số và trả về cảnh báo;
    // người dùng cập nhật lại số ở trang Hồ sơ.
    $phone = PhoneNumber::normalize($validated['so_dien_thoai'] ?? null);
    $phoneWarning = null;
    if ($phone !== null && ! PhoneNumber::isValid($phone)) {
        $phoneWarning = 'Số điện thoại không hợp lệ nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ.';
        $phone = null;
    } elseif ($phone !== null && PhoneNumber::isTaken($phone)) {
        $phoneWarning = 'Số điện thoại đã được tài khoản khác sử dụng nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ.';
        $phone = null;
    }

    $createProfile = fn (?string $phoneToSave): int => DB::transaction(function () use ($authId, $email, $validated, $phoneToSave): int {
        $userId = DB::table('nguoi_dung')->insertGetId([
            'auth_id' => $authId,
            'ho_ten' => $validated['name'],
            'email' => $email,
            'so_dien_thoai' => $phoneToSave,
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

    try {
        $applicationUserId = $createProfile($phone);
    } catch (UniqueConstraintViolationException $exception) {
        // Hai request tạo hồ sơ cùng lúc, hoặc số điện thoại vừa bị tài khoản khác dùng.
        if (DB::table('nguoi_dung')->where('auth_id', $authId)->exists()) {
            return response()->json(['message' => 'Hồ sơ ứng dụng đã tồn tại.'], 409);
        }
        if ($phone === null) {
            throw $exception;
        }
        $phoneWarning = 'Số điện thoại đã được tài khoản khác sử dụng nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ.';
        $applicationUserId = $createProfile(null);
    }

    return response()->json([
        'message' => 'Tạo hồ sơ ứng dụng thành công.',
        'user_id' => $applicationUserId,
        'role' => $validated['role'],
        'warning' => $phoneWarning,
    ], 201);
})->middleware(ValidateSupabaseToken::class);

Route::get('/auth/profile', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $profile = $user->vai_tro === 'PHU_HUYNH'
        ? DB::table('phu_huynh')->where('nguoi_dung_id', $user->id)->first()
        : DB::table('nguoi_giu_tre as gt')
            ->leftJoin('tinh_thanh as tt', 'tt.id', '=', 'gt.tinh_thanh_id')
            ->leftJoin('phuong_xa as px', 'px.id', '=', 'gt.phuong_xa_id')
            ->where('gt.nguoi_dung_id', $user->id)
            ->select('gt.*', 'tt.ten as ten_tinh_thanh', 'px.ten as ten_phuong_xa')
            ->first();

    abort_unless($profile, 404, 'Hồ sơ tài khoản chưa được tạo.');

    $response = ['user' => $user, 'profile' => $profile];
    if ($user->vai_tro === 'NGUOI_GIU_TRE') {
        $response['skills'] = DB::table('ky_nang_nguoi_giu_tre as kngt')
            ->join('danh_muc_ky_nang as dmk', 'dmk.id', '=', 'kngt.danh_muc_ky_nang_id')
            ->where('kngt.nguoi_giu_tre_id', $profile->id)
            ->select('kngt.id', 'dmk.id as danh_muc_ky_nang_id', 'dmk.ten', 'dmk.nhom_ky_nang', 'kngt.muc_do', 'kngt.kinh_nghiem_nam', 'kngt.mo_ta_kinh_nghiem')
            ->orderBy('dmk.ten')
            ->get();
    }

    return response()->json($response);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH,NGUOI_GIU_TRE',
]);

Route::patch('/auth/profile', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $validated = $request->validate([
        'ho_ten' => ['required', 'string', 'max:255'],
        // Độ dài khớp cột DB: so_dien_thoai VARCHAR(20) sau chuẩn hóa, phu_huynh.dia_chi_chi_tiet VARCHAR(255).
        'so_dien_thoai' => ['nullable', 'string', 'max:30'],
        'gioi_thieu' => ['nullable', 'string', 'max:5000'],
        'kinh_nghiem_nam' => ['nullable', 'integer', 'min:0', 'max:80'],
        'dia_chi_lam_viec' => ['nullable', 'string', 'max:500'],
        'tinh_thanh_id' => ['nullable', 'integer', 'exists:tinh_thanh,id'],
        'phuong_xa_id' => ['nullable', 'integer', 'exists:phuong_xa,id'],
        'dia_chi_chi_tiet' => ['nullable', 'string', 'max:500'],
        'ten_ngan_hang' => ['nullable', 'string', 'max:100'],
        'chu_tai_khoan' => ['nullable', 'string', 'max:150'],
        'so_tai_khoan' => ['nullable', 'string', 'max:100'],
    ]);

    if (
        $user->vai_tro === 'NGUOI_GIU_TRE' &&
        $validated['phuong_xa_id'] !== null &&
        $validated['tinh_thanh_id'] === null
    ) {
        return response()->json([
            'message' => 'Vui lòng chọn tỉnh/thành trước khi chọn phường/xã.',
        ], 422);
    }

    if (
        $user->vai_tro === 'NGUOI_GIU_TRE' &&
        $validated['phuong_xa_id'] !== null &&
        ! DB::table('phuong_xa')
            ->where('id', $validated['phuong_xa_id'])
            ->where('tinh_thanh_id', $validated['tinh_thanh_id'])
            ->exists()
    ) {
        return response()->json([
            'message' => 'Phường/xã không thuộc tỉnh/thành đã chọn.',
        ], 422);
    }

    $phone = PhoneNumber::normalize($validated['so_dien_thoai'] ?? null);
    $phoneError = fn (string $message) => response()->json([
        'message' => $message,
        'errors' => ['so_dien_thoai' => [$message]],
    ], 422);

    if ($phone !== null && ! PhoneNumber::isValid($phone)) {
        return $phoneError('Số điện thoại không hợp lệ (chỉ gồm 8–15 chữ số, có thể bắt đầu bằng +).');
    }
    if ($phone !== null && PhoneNumber::isTaken($phone, (int) $user->id)) {
        return $phoneError('Số điện thoại đã được tài khoản khác sử dụng.');
    }

    DB::transaction(function () use ($user, $validated, $phone): void {
        DB::table('nguoi_dung')->where('id', $user->id)->update([
            'ho_ten' => $validated['ho_ten'],
            'so_dien_thoai' => $phone,
            'updated_at' => now(),
        ]);

        if ($user->vai_tro === 'PHU_HUYNH') {
            DB::table('phu_huynh')->where('nguoi_dung_id', $user->id)->update([
                'dia_chi_chi_tiet' => $validated['dia_chi_chi_tiet'] ?? null,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->update([
                'gioi_thieu' => $validated['gioi_thieu'] ?? null,
                'kinh_nghiem_nam' => $validated['kinh_nghiem_nam'] ?? 0,
                'dia_chi_lam_viec' => $validated['dia_chi_lam_viec'] ?? null,
                'updated_at' => now(),
            ]);
        }
    });

    return response()->json([
        'message' => 'Cập nhật hồ sơ thành công.',
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:PHU_HUYNH,NGUOI_GIU_TRE',
]);

Route::get('/caregiver/services', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    return response()->json([
        'data' => DB::table('bang_gia_dich_vu')
            ->where('nguoi_giu_tre_id', $caregiver->id)
            ->orderByDesc('dang_hoat_dong')
            ->orderBy('ten_goi_dich_vu')
            ->get(),
    ]);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::post('/caregiver/services', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    $validated = $request->validate([
        'danh_muc_ky_nang_id' => ['nullable', 'integer', 'exists:danh_muc_ky_nang,id'],
        'ten_goi_dich_vu' => ['required', 'string', 'max:180'],
        'loai_dich_vu' => ['required', 'in:CHAM_SOC,GIA_SU,KY_NANG,KET_HOP'],
        'mo_ta' => ['nullable', 'string', 'max:2000'],
        'don_vi_tinh' => ['required', 'in:THEO_GIO,THEO_NGAY,THEO_BUOI'],
        'don_gia' => ['required', 'numeric', 'gt:0'],
    ]);
    $id = DB::table('bang_gia_dich_vu')->insertGetId($validated + [
        'nguoi_giu_tre_id' => $caregiver->id,
        'dang_hoat_dong' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    return response()->json(['data' => DB::table('bang_gia_dich_vu')->find($id)], 201);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::put('/caregiver/services/{service}', function (Request $request, int $service) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    $validated = $request->validate([
        'danh_muc_ky_nang_id' => ['nullable', 'integer', 'exists:danh_muc_ky_nang,id'],
        'ten_goi_dich_vu' => ['required', 'string', 'max:180'],
        'loai_dich_vu' => ['required', 'in:CHAM_SOC,GIA_SU,KY_NANG,KET_HOP'],
        'mo_ta' => ['nullable', 'string', 'max:2000'],
        'don_vi_tinh' => ['required', 'in:THEO_GIO,THEO_NGAY,THEO_BUOI'],
        'don_gia' => ['required', 'numeric', 'gt:0'],
        'dang_hoat_dong' => ['required', 'boolean'],
    ]);
    $query = DB::table('bang_gia_dich_vu')->where('id', $service)->where('nguoi_giu_tre_id', $caregiver->id);
    abort_unless($query->exists(), 404, 'Không tìm thấy gói dịch vụ.');
    $query->update($validated + ['updated_at' => now()]);
    return response()->json(['data' => DB::table('bang_gia_dich_vu')->find($service)]);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::get('/caregiver/income', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    $bookings = DB::table('don_dat_lich as d')
        ->join('phu_huynh as ph', 'ph.id', '=', 'd.phu_huynh_id')
        ->join('nguoi_dung as nd', 'nd.id', '=', 'ph.nguoi_dung_id')
        ->where('d.nguoi_giu_tre_id', $caregiver->id)
        ->where('d.trang_thai', 'COMPLETED')
        ->select('d.id', 'd.thoi_gian_bat_dau as date', 'd.tong_tien as gross_amount', 'd.tien_coc', 'nd.ho_ten as parent_name', 'd.ten_goi_dich_vu_snapshot')
        ->orderByDesc('d.thoi_gian_bat_dau')->limit(100)->get();
    $transactions = DB::table('giao_dich_thanh_toan')->whereIn('don_dat_lich_id', $bookings->pluck('id'))->orderByDesc('created_at')->get();
    return response()->json([
        'summary' => [
            'completed_jobs' => $bookings->count(),
            'gross_amount' => (float) $bookings->sum('gross_amount'),
            'pending_amount' => (float) $transactions->where('trang_thai', 'PENDING')->sum('so_tien'),
            'paid_amount' => (float) $transactions->where('trang_thai', 'SUCCEEDED')->sum('so_tien'),
        ],
        'transactions' => $bookings,
        'bank' => [
            'ten_ngan_hang' => $caregiver->ten_ngan_hang,
            'chu_tai_khoan' => $caregiver->chu_tai_khoan,
            'so_tai_khoan' => $caregiver->so_tai_khoan_ma_hoa,
            'has_account_number' => filled($caregiver->so_tai_khoan_ma_hoa),
        ],
    ]);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::get('/caregiver/earnings', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $bookings = DB::table('don_dat_lich')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('trang_thai', 'COMPLETED')
        ->get(['id', 'tong_tien', 'thoi_gian_bat_dau', 'ten_goi_dich_vu_snapshot']);
    $bookingIds = $bookings->pluck('id');
    $payouts = DB::table('giao_dich_thanh_toan')
        ->whereIn('don_dat_lich_id', $bookingIds)
        ->where('loai_giao_dich', 'GIAI_NGAN')
        ->whereIn('trang_thai', ['PENDING', 'SUCCEEDED'])
        ->get(['don_dat_lich_id', 'so_tien', 'trang_thai']);
    $reservedByBooking = $payouts->groupBy('don_dat_lich_id')->map(fn ($items) => (float) $items->sum('so_tien'));
    $availableBalance = (float) $bookings->sum(fn ($booking) => max(0, (float) $booking->tong_tien - ($reservedByBooking[$booking->id] ?? 0)));

    return response()->json([
        'summary' => [
            'completed_jobs' => $bookings->count(),
            'gross_amount' => (float) $bookings->sum('tong_tien'),
            'available_balance' => $availableBalance,
            'pending_payout' => (float) $payouts->where('trang_thai', 'PENDING')->sum('so_tien'),
        ],
        'bank' => [
            'ten_ngan_hang' => $caregiver->ten_ngan_hang,
            'chu_tai_khoan' => $caregiver->chu_tai_khoan,
            'so_tai_khoan' => $caregiver->so_tai_khoan_ma_hoa,
            'has_account_number' => filled($caregiver->so_tai_khoan_ma_hoa),
        ],
        'transactions' => $bookings->map(fn ($booking) => [
            'id' => $booking->id,
            'date' => $booking->thoi_gian_bat_dau,
            'amount' => (float) $booking->tong_tien,
            'service_name' => $booking->ten_goi_dich_vu_snapshot,
            'reserved_amount' => $reservedByBooking[$booking->id] ?? 0,
        ])->values(),
    ]);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::post('/caregiver/earnings/withdraw', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    abort_if(!filled($caregiver->ten_ngan_hang) || !filled($caregiver->chu_tai_khoan) || !filled($caregiver->so_tai_khoan_ma_hoa), 422, 'Vui lòng cập nhật tài khoản ngân hàng trước khi rút tiền.');

    $validated = $request->validate(['amount' => ['required', 'numeric', 'gt:0']]);
    $amount = round((float) $validated['amount']);
    abort_if($amount < 10000, 422, 'Số tiền rút tối thiểu là 10.000đ.');

    $result = DB::transaction(function () use ($caregiver, $user, $amount) {
        $bookings = DB::table('don_dat_lich')->where('nguoi_giu_tre_id', $caregiver->id)->where('trang_thai', 'COMPLETED')->lockForUpdate()->get(['id', 'tong_tien']);
        $remaining = $amount;
        $created = [];
        foreach ($bookings as $booking) {
            if ($remaining <= 0) break;
            $reserved = (float) DB::table('giao_dich_thanh_toan')->where('don_dat_lich_id', $booking->id)->where('loai_giao_dich', 'GIAI_NGAN')->whereIn('trang_thai', ['PENDING', 'SUCCEEDED'])->sum('so_tien');
            $room = max(0, (float) $booking->tong_tien - $reserved);
            $payout = min($remaining, $room);
            if ($payout <= 0) continue;
            $id = DB::table('giao_dich_thanh_toan')->insertGetId([
                'don_dat_lich_id' => $booking->id,
                'nguoi_thanh_toan_id' => $user->id,
                'nguoi_nhan_id' => $user->id,
                'loai_giao_dich' => 'GIAI_NGAN',
                'nha_cung_cap' => 'BANK_TRANSFER',
                'ma_giao_dich_noi_bo' => 'PAYOUT-' . (string) Str::uuid(),
                'so_tien' => $payout,
                'don_vi_tien' => 'VND',
                'trang_thai' => 'PENDING',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created[] = $id;
            $remaining -= $payout;
        }
        abort_if($remaining > 0, 422, 'Số tiền rút vượt quá số dư khả dụng.');
        return $created;
    });

    return response()->json(['message' => 'Đã tiếp nhận yêu cầu rút tiền, đang chờ xử lý.', 'transaction_ids' => $result], 202);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::patch('/caregiver/bank-account', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    $validated = $request->validate([
        'ten_ngan_hang' => ['required', 'string', 'max:100'],
        'chu_tai_khoan' => ['required', 'string', 'max:150'],
        'so_tai_khoan' => ['required', 'string', 'max:100'],
    ]);
    DB::table('nguoi_giu_tre')->where('id', $caregiver->id)->update([
        'ten_ngan_hang' => $validated['ten_ngan_hang'],
        'chu_tai_khoan' => $validated['chu_tai_khoan'],
        'so_tai_khoan_ma_hoa' => $validated['so_tai_khoan'],
        'updated_at' => now(),
    ]);
    return response()->json(['message' => 'Đã lưu tài khoản ngân hàng.']);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::get('/caregiver/blocked-times', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    return response()->json(['data' => DB::table('lich_nghi_dot_xuat')->where('nguoi_giu_tre_id', $caregiver->id)->where('thoi_gian_ket_thuc', '>=', now())->orderBy('thoi_gian_bat_dau')->get()]);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::post('/caregiver/blocked-times', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    $validated = $request->validate([
        'thoi_gian_bat_dau' => ['required', 'date'],
        'thoi_gian_ket_thuc' => ['required', 'date', 'after:thoi_gian_bat_dau'],
        'ly_do' => ['nullable', 'string', 'max:500'],
        'ca_ngay' => ['boolean'],
    ], [
        'thoi_gian_ket_thuc.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
    ]);
    $start = BusinessTime::parseInput($validated['thoi_gian_bat_dau']);
    $end = BusinessTime::parseInput($validated['thoi_gian_ket_thuc']);
    abort_if($end->lessThanOrEqualTo($start), 422, 'Thời gian kết thúc phải sau thời gian bắt đầu.');
    $overlap = DB::table('don_dat_lich')->where('nguoi_giu_tre_id', $caregiver->id)->whereIn('trang_thai', ['ACCEPTED','CONFIRMED','IN_PROGRESS','WAITING_PARENT_CONFIRMATION'])->where('thoi_gian_bat_dau', '<', $end)->where('thoi_gian_ket_thuc', '>', $start)->exists();
    abort_if($overlap, 422, 'Khoảng nghỉ trùng với ca đã được xác nhận.');
    $id = DB::table('lich_nghi_dot_xuat')->insertGetId([
        'nguoi_giu_tre_id' => $caregiver->id,
        'thoi_gian_bat_dau' => $start,
        'thoi_gian_ket_thuc' => $end,
        'ly_do' => $validated['ly_do'] ?? null,
        'ca_ngay' => $validated['ca_ngay'] ?? false,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    return response()->json(['data' => DB::table('lich_nghi_dot_xuat')->find($id)], 201);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

Route::delete('/caregiver/blocked-times/{blockedTime}', function (Request $request, int $blockedTime) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $user->id)->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    $deleted = DB::table('lich_nghi_dot_xuat')->where('id', $blockedTime)->where('nguoi_giu_tre_id', $caregiver->id)->delete();
    abort_unless($deleted, 404, 'Không tìm thấy khoảng nghỉ.');
    return response()->json(['message' => 'Đã xóa khoảng nghỉ.']);
})->middleware([ValidateSupabaseToken::class, 'application.role:NGUOI_GIU_TRE']);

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
        ->select('kngt.id', 'dmk.id as danh_muc_ky_nang_id', 'dmk.ten', 'dmk.nhom_ky_nang', 'kngt.muc_do', 'kngt.kinh_nghiem_nam', 'kngt.mo_ta_kinh_nghiem')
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

Route::post('/caregiver/skills', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $validated = $request->validate([
        'danh_muc_ky_nang_id' => ['required', 'integer', 'exists:danh_muc_ky_nang,id'],
        'muc_do' => ['required', 'in:CO_BAN,TRUNG_CAP,NANG_CAO,CHUYEN_NGHIEP'],
        'kinh_nghiem_nam' => ['required', 'integer', 'min:0', 'max:80'],
        'mo_ta_kinh_nghiem' => ['nullable', 'string', 'max:2000'],
    ]);

    $skillCategory = DB::table('danh_muc_ky_nang')
        ->where('id', $validated['danh_muc_ky_nang_id'])
        ->where('dang_hoat_dong', true)
        ->first();
    abort_unless($skillCategory, 422, 'Kỹ năng này hiện không hoạt động.');

    $alreadyAdded = DB::table('ky_nang_nguoi_giu_tre')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('danh_muc_ky_nang_id', $validated['danh_muc_ky_nang_id'])
        ->exists();
    if ($alreadyAdded) {
        return response()->json([
            'message' => 'Bạn đã thêm kỹ năng này vào hồ sơ.',
        ], 409);
    }

    $skillId = DB::table('ky_nang_nguoi_giu_tre')->insertGetId([
        'nguoi_giu_tre_id' => $caregiver->id,
        'danh_muc_ky_nang_id' => $validated['danh_muc_ky_nang_id'],
        'muc_do' => $validated['muc_do'],
        'kinh_nghiem_nam' => $validated['kinh_nghiem_nam'],
        'mo_ta_kinh_nghiem' => $validated['mo_ta_kinh_nghiem'] ?? null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $skill = DB::table('ky_nang_nguoi_giu_tre as kngt')
        ->join('danh_muc_ky_nang as dmk', 'dmk.id', '=', 'kngt.danh_muc_ky_nang_id')
        ->where('kngt.id', $skillId)
        ->select(
            'kngt.id',
            'dmk.id as danh_muc_ky_nang_id',
            'dmk.ten',
            'dmk.nhom_ky_nang',
            'kngt.muc_do',
            'kngt.kinh_nghiem_nam',
            'kngt.mo_ta_kinh_nghiem'
        )
        ->first();

    return response()->json([
        'message' => 'Đã thêm kỹ năng vào hồ sơ.',
        'data' => $skill,
    ], 201);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

Route::put('/caregiver/skills/{skill}', function (Request $request, int $skill) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $validated = $request->validate([
        'muc_do' => ['required', 'in:CO_BAN,TRUNG_CAP,NANG_CAO,CHUYEN_NGHIEP'],
        'kinh_nghiem_nam' => ['required', 'integer', 'min:0', 'max:80'],
        'mo_ta_kinh_nghiem' => ['nullable', 'string', 'max:2000'],
    ]);

    $skillQuery = DB::table('ky_nang_nguoi_giu_tre')
        ->where('id', $skill)
        ->where('nguoi_giu_tre_id', $caregiver->id);
    abort_unless($skillQuery->exists(), 404, 'Không tìm thấy kỹ năng trong hồ sơ.');

    $skillQuery->update([
            'muc_do' => $validated['muc_do'],
            'kinh_nghiem_nam' => $validated['kinh_nghiem_nam'],
            'mo_ta_kinh_nghiem' => $validated['mo_ta_kinh_nghiem'] ?? null,
            'updated_at' => now(),
        ]);

    $updatedSkill = DB::table('ky_nang_nguoi_giu_tre as kngt')
        ->join('danh_muc_ky_nang as dmk', 'dmk.id', '=', 'kngt.danh_muc_ky_nang_id')
        ->where('kngt.id', $skill)
        ->select(
            'kngt.id',
            'dmk.ten',
            'dmk.nhom_ky_nang',
            'kngt.muc_do',
            'kngt.kinh_nghiem_nam',
            'kngt.mo_ta_kinh_nghiem'
        )
        ->first();

    return response()->json([
        'message' => 'Đã cập nhật kỹ năng.',
        'data' => $updatedSkill,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

// 16. Lịch rảnh theo tuần của người giữ trẻ
Route::get('/caregiver/availability', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $weekStart = $request->query('week_start')
        ? Carbon::createFromFormat('Y-m-d', $request->query('week_start'))->startOfDay()
        : now()->startOfWeek(Carbon::MONDAY);
    $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();
    $exactSchedule = DB::table('lich_ranh_hang_tuan')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->whereDate('ngay_hieu_luc_tu', $weekStart->toDateString())
        ->whereDate('ngay_hieu_luc_den', $weekEnd->toDateString());
    $legacySchedule = DB::table('lich_ranh_hang_tuan')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->whereNull('ngay_hieu_luc_tu')
        ->whereNull('ngay_hieu_luc_den');
    $isCurrentWeek = $weekStart->toDateString() === now()->startOfWeek(Carbon::MONDAY)->toDateString();
    $hasSchedule = $exactSchedule->exists() || ($isCurrentWeek && $legacySchedule->exists());
    $slots = DB::table('lich_ranh_hang_tuan')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->where('dang_hoat_dong', true)
        ->where(function ($query) use ($weekStart, $weekEnd) {
            $query->where(function ($exact) use ($weekStart, $weekEnd) {
                $exact->whereDate('ngay_hieu_luc_tu', $weekStart->toDateString())
                    ->whereDate('ngay_hieu_luc_den', $weekEnd->toDateString());
            });
            if ($weekStart->toDateString() === now()->startOfWeek(Carbon::MONDAY)->toDateString()) {
                $query->orWhere(function ($legacy) {
                    $legacy->whereNull('ngay_hieu_luc_tu')->whereNull('ngay_hieu_luc_den');
                });
            }
        })
        ->select('id', 'thu_trong_tuan as day', 'gio_bat_dau as start', 'gio_ket_thuc as end')
        ->orderBy('thu_trong_tuan')
        ->orderBy('gio_bat_dau')
        ->get();

    $booked = DB::table('don_dat_lich')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'WAITING_PARENT_CONFIRMATION'])
        ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($weekEnd))
        ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($weekStart))
        ->select('thoi_gian_bat_dau', 'thoi_gian_ket_thuc')
        ->get()
        ->flatMap(function ($booking) {
            $start = BusinessTime::toLocal($booking->thoi_gian_bat_dau);
            $end = BusinessTime::toLocal($booking->thoi_gian_ket_thuc);
            $cells = collect();

            for ($hour = 6; $hour < 20; $hour += 2) {
                $slotStart = $start->copy()->setTime($hour, 0);
                $slotEnd = $slotStart->copy()->addHours(2);
                if ($slotStart->lt($end) && $slotEnd->gt($start)) {
                    $cells->push([
                        'day' => $start->dayOfWeekIso,
                        'start' => $slotStart->format('H:i'),
                        'end' => $slotEnd->format('H:i'),
                    ]);
                }
            }

            return $cells;
        })
        ->unique(fn ($slot) => "{$slot['day']}:{$slot['start']}:{$slot['end']}")
        ->values();

    return response()->json([
        'slots' => $slots,
        'booked' => $booked,
        'has_schedule' => $hasSchedule,
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

Route::put('/caregiver/availability', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $validated = $request->validate([
        'slots' => 'present|array',
        'week_start' => ['required', 'date_format:Y-m-d'],
        'slots.*.day' => 'required|integer|between:1,7',
        'slots.*.start' => ['required', 'date_format:H:i'],
        'slots.*.end' => ['required', 'date_format:H:i'],
    ]);
    $weekStart = Carbon::createFromFormat('Y-m-d', $validated['week_start'])->startOfDay();
    abort_if($weekStart->dayOfWeekIso !== 1, 422, 'Ngày bắt đầu tuần phải là thứ Hai.');
    $weekEnd = $weekStart->copy()->addDays(6)->endOfDay();

    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');

    $desired = collect($validated['slots'])->mapWithKeys(function (array $slot) {
        $start = Carbon::createFromFormat('H:i', $slot['start']);
        $end = Carbon::createFromFormat('H:i', $slot['end']);
        abort_if($end->lessThanOrEqualTo($start), 422, 'Khung giờ rảnh không hợp lệ.');

        return [
            "{$slot['day']}:{$slot['start']}:{$slot['end']}" => [
                'day' => $slot['day'],
                'start' => $slot['start'],
                'end' => $slot['end'],
            ],
        ];
    });

    $booked = DB::table('don_dat_lich')
        ->where('nguoi_giu_tre_id', $caregiver->id)
        ->whereIn('trang_thai', ['ACCEPTED', 'CONFIRMED', 'IN_PROGRESS', 'WAITING_PARENT_CONFIRMATION'])
        ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($weekEnd))
        ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($weekStart))
        ->select('thoi_gian_bat_dau', 'thoi_gian_ket_thuc')
        ->get()
        ->flatMap(function ($booking) {
            $start = BusinessTime::toLocal($booking->thoi_gian_bat_dau);
            $end = BusinessTime::toLocal($booking->thoi_gian_ket_thuc);
            $cells = collect();

            for ($hour = 6; $hour < 20; $hour += 2) {
                $slotStart = $start->copy()->setTime($hour, 0);
                $slotEnd = $slotStart->copy()->addHours(2);
                if ($slotStart->lt($end) && $slotEnd->gt($start)) {
                    $cells->push("{$start->dayOfWeekIso}:{$slotStart->format('H:i')}:{$slotEnd->format('H:i')}");
                }
            }

            return $cells;
        })
        ->unique()
        ->flip();

    DB::transaction(function () use ($caregiver, $desired, $booked, $weekStart, $weekEnd): void {
        $existing = DB::table('lich_ranh_hang_tuan')
            ->where('nguoi_giu_tre_id', $caregiver->id)
            ->where(function ($query) use ($weekStart, $weekEnd) {
                $query->where(function ($exact) use ($weekStart, $weekEnd) {
                    $exact->whereDate('ngay_hieu_luc_tu', $weekStart->toDateString())
                        ->whereDate('ngay_hieu_luc_den', $weekEnd->toDateString());
                });
                if ($weekStart->toDateString() === now()->startOfWeek(Carbon::MONDAY)->toDateString()) {
                    $query->orWhere(function ($legacy) {
                        $legacy->whereNull('ngay_hieu_luc_tu')->whereNull('ngay_hieu_luc_den');
                    });
                }
            })
            ->get();

        foreach ($existing as $slot) {
            // Cột TIME trả về dạng "08:00:00"; chuẩn hóa về "08:00" để khớp với
            // khóa của $desired và $booked, nếu không ô đã có đơn sẽ bị tắt nhầm.
            $slotStart = substr((string) $slot->gio_bat_dau, 0, 5);
            $slotEnd = substr((string) $slot->gio_ket_thuc, 0, 5);
            $key = "{$slot->thu_trong_tuan}:{$slotStart}:{$slotEnd}";
            if (! $booked->has($key) && ! $desired->has($key)) {
                DB::table('lich_ranh_hang_tuan')
                    ->where('id', $slot->id)
                    ->update([
                        'dang_hoat_dong' => false,
                        'ngay_hieu_luc_tu' => $weekStart->toDateString(),
                        'ngay_hieu_luc_den' => $weekEnd->toDateString(),
                        'updated_at' => now(),
                    ]);
            }
        }

        foreach ($desired as $key => $slot) {
            if ($booked->has($key)) {
                continue;
            }

            $exists = DB::table('lich_ranh_hang_tuan')
                ->where('nguoi_giu_tre_id', $caregiver->id)
                ->where('thu_trong_tuan', $slot['day'])
                ->where('gio_bat_dau', $slot['start'])
                ->where('gio_ket_thuc', $slot['end'])
                ->first();

            if ($exists) {
                DB::table('lich_ranh_hang_tuan')
                    ->where('id', $exists->id)
                    ->update([
                        'dang_hoat_dong' => true,
                        'ngay_hieu_luc_tu' => $weekStart->toDateString(),
                        'ngay_hieu_luc_den' => $weekEnd->toDateString(),
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('lich_ranh_hang_tuan')->insert([
                    'nguoi_giu_tre_id' => $caregiver->id,
                    'thu_trong_tuan' => $slot['day'],
                    'gio_bat_dau' => $slot['start'],
                    'gio_ket_thuc' => $slot['end'],
                    'ngay_hieu_luc_tu' => $weekStart->toDateString(),
                    'ngay_hieu_luc_den' => $weekEnd->toDateString(),
                    'dang_hoat_dong' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if ($desired->isEmpty() && ! $booked->isEmpty()) {
            return;
        }
        if ($desired->isEmpty()) {
            DB::table('lich_ranh_hang_tuan')->insert([
                'nguoi_giu_tre_id' => $caregiver->id,
                'thu_trong_tuan' => 1,
                'gio_bat_dau' => '06:00',
                'gio_ket_thuc' => '08:00',
                'ngay_hieu_luc_tu' => $weekStart->toDateString(),
                'ngay_hieu_luc_den' => $weekEnd->toDateString(),
                'dang_hoat_dong' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    });

    return response()->json([
        'message' => 'Đã cập nhật lịch rảnh thành công.',
    ]);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

// 17. Gửi tài liệu KYC người giữ trẻ
Route::post('/caregiver/kyc', function (Request $request) {
    $user = $request->attributes->get('application_user');
    $kycDisk = (string) config('filesystems.default');
    abort_unless($kycDisk !== '', 500, 'Storage KYC chưa được cấu hình.');
    $request->validate([
        'cccd_front' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        'cccd_back' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        'certificates' => 'nullable|array|max:1',
        'certificates.*' => 'file|mimes:jpg,jpeg,png,pdf|max:10240',
    ]);

    $caregiver = DB::table('nguoi_giu_tre')
        ->where('nguoi_dung_id', $user->id)
        ->first();
    abort_unless($caregiver, 404, 'Hồ sơ người giữ trẻ chưa được tạo.');
    abort_if(in_array($caregiver->trang_thai_kyc, ['PENDING', 'VERIFIED'], true), 409, 'Hồ sơ KYC hiện không thể gửi lại.');

    $storedPaths = [];

    try {
        $documents = [
            ['field' => 'cccd_front', 'type' => 'CCCD_MAT_TRUOC'],
            ['field' => 'cccd_back', 'type' => 'CCCD_MAT_SAU'],
        ];

        foreach ($request->file('certificates', []) as $certificate) {
            $documents[] = [
                'file' => $certificate,
                'type' => 'CHUNG_CHI',
            ];
        }

        DB::transaction(function () use ($request, $caregiver, &$storedPaths, $documents, $kycDisk): void {
            $oldDocuments = DB::table('bang_cap_xac_thuc')
                ->where('nguoi_giu_tre_id', $caregiver->id)
                ->where('trang_thai_duyet', 'REJECTED')
                ->get();

            foreach ($oldDocuments as $oldDocument) {
                Storage::disk($kycDisk)->delete($oldDocument->duong_dan_storage);
            }
            DB::table('bang_cap_xac_thuc')
                ->where('nguoi_giu_tre_id', $caregiver->id)
                ->where('trang_thai_duyet', 'REJECTED')
                ->delete();

            foreach ($documents as $document) {
                $file = $document['file'] ?? $request->file($document['field']);
                $path = $file->store("kyc/{$caregiver->id}", $kycDisk);
                $storedPaths[] = $path;

                DB::table('bang_cap_xac_thuc')->insert([
                    'nguoi_giu_tre_id' => $caregiver->id,
                    'loai_giay_to' => $document['type'],
                    'ten_giay_to' => $file->getClientOriginalName(),
                    'duong_dan_storage' => $path,
                    'trang_thai_duyet' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('nguoi_giu_tre')
                ->where('id', $caregiver->id)
                ->update([
                    'trang_thai_kyc' => 'PENDING',
                    'updated_at' => now(),
                ]);
        });
    } catch (\Throwable $exception) {
        foreach ($storedPaths as $path) {
            Storage::disk($kycDisk)->delete($path);
        }
        throw $exception;
    }

    return response()->json([
        'message' => 'Hồ sơ xác thực đã được gửi thành công.',
        'status' => 'PENDING',
    ], 201);
})->middleware([
    ValidateSupabaseToken::class,
    'application.role:NGUOI_GIU_TRE',
]);

// 18. Tài liệu KYC người giữ trẻ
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
