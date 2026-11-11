<?php

namespace App\Http\Requests\NguoiGiuTre;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /caregiver/blocked-times (03 §7.5).
 * - Nghỉ theo giờ: thoi_gian_bat_dau + thoi_gian_ket_thuc ("YYYY-MM-DDTHH:mm", hiểu là giờ VN nếu không có offset).
 * - Nghỉ cả ngày / nhiều ngày: ca_ngay=true, thoi_gian_bat_dau = ngày đầu, thoi_gian_ket_thuc = ngày cuối (tùy chọn).
 */
class LichNghiRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'thoi_gian_bat_dau' => ['required', 'date'],
            'thoi_gian_ket_thuc' => ['required_unless:ca_ngay,true,1', 'nullable', 'date'],
            'ly_do' => ['nullable', 'string', 'max:500'],
            'ca_ngay' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'thoi_gian_bat_dau.required' => 'Vui lòng chọn thời gian bắt đầu nghỉ.',
            'thoi_gian_ket_thuc.required_unless' => 'Vui lòng chọn thời gian kết thúc nghỉ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'thoi_gian_bat_dau' => 'thời gian bắt đầu',
            'thoi_gian_ket_thuc' => 'thời gian kết thúc',
            'ly_do' => 'lý do',
        ];
    }
}
