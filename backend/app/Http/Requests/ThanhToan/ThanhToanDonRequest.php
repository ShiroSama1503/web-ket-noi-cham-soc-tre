<?php

namespace App\Http\Requests\ThanhToan;

use Illuminate\Foundation\Http\FormRequest;

/** POST /bookings/{id}/pay — khoan (COC|CON_LAI|TOAN_BO), dung_vi (09 §2.2). */
class ThanhToanDonRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'khoan' => ['required', 'in:COC,CON_LAI,TOAN_BO'],
            'dung_vi' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['khoan' => 'khoản thanh toán', 'dung_vi' => 'dùng số dư ví'];
    }
}
