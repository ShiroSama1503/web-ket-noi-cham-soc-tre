<?php

namespace App\Http\Requests\ThanhToan;

use Illuminate\Foundation\Http\FormRequest;

/** POST /recurring-bookings/{id}/pay — dot, dung_vi (09 §7). */
class ThanhToanDotRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dot' => ['required', 'integer', 'min:1'],
            'dung_vi' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['dot' => 'đợt thanh toán', 'dung_vi' => 'dùng số dư ví'];
    }
}
