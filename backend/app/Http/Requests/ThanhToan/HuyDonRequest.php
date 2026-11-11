<?php

namespace App\Http\Requests\ThanhToan;

use App\Enums\NoiNhanHoanTien;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** PATCH /bookings/{id}/cancel, /recurring-bookings/{id}/cancel — reason ≤ 500, nơi nhận hoàn (09 §5.3). */
class HuyDonRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
            'noi_nhan_hoan_tien' => ['nullable', Rule::enum(NoiNhanHoanTien::class)],
        ];
    }

    public function attributes(): array
    {
        return ['reason' => 'lý do', 'noi_nhan_hoan_tien' => 'nơi nhận tiền hoàn'];
    }

    public function noiNhan(): ?NoiNhanHoanTien
    {
        return $this->filled('noi_nhan_hoan_tien') ? NoiNhanHoanTien::from($this->input('noi_nhan_hoan_tien')) : null;
    }
}
