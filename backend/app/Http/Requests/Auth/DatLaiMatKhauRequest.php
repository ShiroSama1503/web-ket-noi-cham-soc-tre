<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** POST /auth/reset-password (03 §2.5). */
class DatLaiMatKhauRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'mat_khau' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
