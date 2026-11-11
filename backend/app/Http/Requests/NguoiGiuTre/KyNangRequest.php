<?php

namespace App\Http\Requests\NguoiGiuTre;

use App\Enums\MucDoKyNang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /caregiver/skills, PUT /caregiver/skills/{id} (03 §3.3). Khi sửa không đổi được danh mục. */
class KyNangRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'muc_do' => ['required', Rule::enum(MucDoKyNang::class)],
            'kinh_nghiem_nam' => ['required', 'integer', 'min:0', 'max:80'],
            'mo_ta_kinh_nghiem' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isMethod('POST')) {
            $rules['danh_muc_ky_nang_id'] = ['required', 'integer', Rule::exists('danh_muc_ky_nang', 'id')];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'danh_muc_ky_nang_id' => 'kỹ năng',
            'muc_do' => 'mức độ',
            'mo_ta_kinh_nghiem' => 'mô tả kinh nghiệm',
        ];
    }
}
