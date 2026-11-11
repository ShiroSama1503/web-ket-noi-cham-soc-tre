<?php

namespace App\Http\Requests\HoSo;

use Illuminate\Foundation\Http\FormRequest;

/** POST /auth/avatar — jpg/png/webp ≤ 2 MB (04 §2.3). */
class AnhDaiDienRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.required' => 'Vui lòng chọn ảnh đại diện.',
            'avatar.mimes' => 'Ảnh đại diện chỉ nhận JPG, PNG hoặc WEBP.',
            'avatar.image' => 'Ảnh đại diện chỉ nhận JPG, PNG hoặc WEBP.',
            'avatar.max' => 'Ảnh đại diện không được lớn hơn 2 MB.',
        ];
    }
}
