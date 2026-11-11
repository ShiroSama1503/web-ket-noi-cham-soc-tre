<?php

namespace App\Http\Requests\DatLich;

use Illuminate\Foundation\Http\FormRequest;

/** Thao tác chỉ cần lý do tùy chọn ≤ 500 (hủy đơn, từ chối chuỗi). */
class LyDoRequest extends FormRequest
{
    public function rules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:500']];
    }

    public function attributes(): array
    {
        return ['reason' => 'lý do'];
    }
}
