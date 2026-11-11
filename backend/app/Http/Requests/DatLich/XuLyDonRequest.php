<?php

namespace App\Http\Requests\DatLich;

use Illuminate\Foundation\Http\FormRequest;

/** PATCH /bookings/{id}/status (GT): status ACCEPTED | REJECTED, reason? ≤ 500 (03 §8.6). */
class XuLyDonRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:ACCEPTED,REJECTED'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'trạng thái', 'reason' => 'lý do'];
    }
}
