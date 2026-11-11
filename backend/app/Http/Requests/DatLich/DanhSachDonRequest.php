<?php

namespace App\Http\Requests\DatLich;

use App\Enums\TrangThaiDon;
use Illuminate\Foundation\Http\FormRequest;

/** GET /bookings?status=PENDING,ACCEPTED&from=&to=&page=&per_page= (03 §8.7). */
class DanhSachDonRequest extends FormRequest
{
    public function rules(): array
    {
        $ma = implode('|', TrangThaiDon::values());

        return [
            'status' => ['nullable', 'string', "regex:/^({$ma})(,({$ma}))*$/"],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return ['status.regex' => 'Trạng thái lọc không hợp lệ.'];
    }

    /** @return list<string> */
    public function trangThai(): array
    {
        return $this->filled('status') ? array_values(array_unique(explode(',', $this->input('status')))) : [];
    }
}
