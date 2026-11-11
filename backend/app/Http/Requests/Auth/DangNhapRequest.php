<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** POST /auth/login (03 §2.4). */
class DangNhapRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'mat_khau' => ['required', 'string', 'max:255'],
        ];
    }
}
