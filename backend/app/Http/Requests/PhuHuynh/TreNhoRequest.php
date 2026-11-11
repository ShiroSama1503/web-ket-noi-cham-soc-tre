<?php

namespace App\Http\Requests\PhuHuynh;

use App\Enums\GioiTinh;
use App\Enums\NhomMau;
use App\Services\BusinessTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /children (ho_ten bắt buộc), PUT /children/{id} (chỉ cập nhật trường gửi lên) — 03 §3.4. */
class TreNhoRequest extends FormRequest
{
    public function rules(): array
    {
        $taoMoi = $this->isMethod('POST');

        return [
            'ho_ten' => [$taoMoi ? 'required' : 'sometimes', 'required', 'string', 'max:255'],
            'ngay_sinh' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.BusinessTime::now()->toDateString()],
            'gioi_tinh' => ['sometimes', 'nullable', Rule::enum(GioiTinh::class)],
            'nhom_mau' => ['sometimes', 'nullable', Rule::enum(NhomMau::class)],
            'di_ung' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'tinh_cach' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'so_thich' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'luu_y_dac_biet' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'ho_ten.required' => 'Vui lòng nhập họ tên của bé.',
            'ngay_sinh.before_or_equal' => 'Ngày sinh không được ở tương lai.',
            'ngay_sinh.date_format' => 'Ngày sinh phải có dạng YYYY-MM-DD.',
        ];
    }
}
