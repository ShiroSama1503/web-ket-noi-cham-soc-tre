<?php

namespace App\Http\Requests\ThanhToan;

use Illuminate\Foundation\Http\FormRequest;

/** PATCH /wallet/bank-account. */
class TaiKhoanNganHangRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'ten_ngan_hang' => ['required', 'string', 'max:100'],
            'chu_tai_khoan' => ['required', 'string', 'max:150'],
            'so_tai_khoan' => ['required', 'string', 'regex:/^[0-9 ]{6,30}$/'],
        ];
    }

    public function messages(): array
    {
        return ['so_tai_khoan.regex' => 'Số tài khoản chỉ gồm chữ số (6–30 ký tự).'];
    }

    public function attributes(): array
    {
        return ['ten_ngan_hang' => 'tên ngân hàng', 'chu_tai_khoan' => 'chủ tài khoản', 'so_tai_khoan' => 'số tài khoản'];
    }
}
