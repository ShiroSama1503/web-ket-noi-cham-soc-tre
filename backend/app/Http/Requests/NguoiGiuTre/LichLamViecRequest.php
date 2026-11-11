<?php

namespace App\Http\Requests\NguoiGiuTre;

use App\Enums\TrangThaiNhanViec;
use App\Services\BusinessTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /caregiver/work-schedule (03 §7.1). Gửi TOÀN BỘ lịch tuần.
 * Bước 30 phút, kết thúc sau bắt đầu: kiểm tra trong WorkScheduleService (thông báo chung theo 03 §7.1).
 */
class LichLamViecRequest extends FormRequest
{
    private const GIO = '/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/';

    public function rules(): array
    {
        return [
            'khung_gio' => ['present', 'array', 'max:70'],
            'khung_gio.*.thu' => ['required', 'integer', 'between:1,7'],
            'khung_gio.*.bat_dau' => ['required', 'string', 'regex:'.self::GIO],
            'khung_gio.*.ket_thuc' => ['required', 'string', 'regex:'.self::GIO],
            'ghi_chu_lich' => ['sometimes', 'nullable', 'string', 'max:255'],
            'trang_thai_nhan_viec' => ['sometimes', Rule::enum(TrangThaiNhanViec::class)],
            'tam_ngung_den' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.BusinessTime::now()->toDateString()],
            'dat_truoc_toi_thieu_gio' => ['sometimes', 'integer', 'between:0,72'],
            'dat_truoc_toi_da_tuan' => ['sometimes', 'integer', 'between:1,12'],
            'nghi_giua_ca_phut' => ['sometimes', 'integer', 'between:0,120', 'multiple_of:15'],
        ];
    }

    public function messages(): array
    {
        $saiKhung = 'Khung giờ không hợp lệ (bước 30 phút, giờ kết thúc phải sau giờ bắt đầu).';

        return [
            'khung_gio.*.bat_dau.regex' => $saiKhung,
            'khung_gio.*.ket_thuc.regex' => $saiKhung,
            'khung_gio.*.thu.between' => 'Thứ phải từ 1 (Thứ 2) đến 7 (Chủ Nhật).',
            'tam_ngung_den.after_or_equal' => 'Ngày tạm ngưng phải từ hôm nay trở đi.',
            'nghi_giua_ca_phut.multiple_of' => 'Thời gian nghỉ giữa ca phải là bội số của 15 phút.',
        ];
    }

    public function attributes(): array
    {
        return [
            'ghi_chu_lich' => 'ghi chú lịch',
            'dat_truoc_toi_thieu_gio' => 'thời gian đặt trước tối thiểu',
            'dat_truoc_toi_da_tuan' => 'thời gian nhận đặt trước tối đa',
            'nghi_giua_ca_phut' => 'thời gian nghỉ giữa ca',
        ];
    }

    /** @return array<string, mixed> */
    public function caiDat(): array
    {
        return collect($this->validated())->except('khung_gio')->all();
    }
}
