<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** PATCH /auth/password. */
class DoiMatKhauRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mat_khau_hien_tai' => ['required', 'string', 'current_password:sanctum'],
            'mat_khau' => ['required', 'string', 'confirmed', 'different:mat_khau_hien_tai', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'mat_khau_hien_tai.current_password' => 'Mật khẩu hiện tại không đúng.',
            'mat_khau.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ];
    }
}
