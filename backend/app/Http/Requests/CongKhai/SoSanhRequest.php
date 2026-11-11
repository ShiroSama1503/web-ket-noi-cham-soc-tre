<?php

namespace App\Http\Requests\CongKhai;

use App\Http\Requests\Concerns\DocNhuCauLich;
use Illuminate\Foundation\Http\FormRequest;

/** GET /caregivers/compare?ids=3,7,9 — tối đa 3 người (03 §7.4). */
class SoSanhRequest extends FormRequest
{
    use DocNhuCauLich;

    public function rules(): array
    {
        return [
            'ids' => ['required', 'string', 'regex:/^\d+(,\d+){0,2}$/'],
            ...$this->quyTacNhuCauLich(),
        ];
    }

    public function messages(): array
    {
        return $this->thongBaoNhuCauLich() + [
            'ids.required' => 'Vui lòng chọn người cần so sánh.',
            'ids.regex' => 'Chỉ so sánh được tối đa 3 người.',
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_unique(array_map('intval', explode(',', $this->input('ids')))));
    }
}
