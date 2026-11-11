<?php

namespace App\Http\Requests\Auth;

use App\Enums\VaiTro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** POST /auth/register (03 §2.2). */
class DangKyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'ho_ten' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('nguoi_dung', 'email')],
            'mat_khau' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'vai_tro' => ['required', Rule::enum(VaiTro::class)],
            // Sai định dạng / trùng không chặn đăng ký — xử lý thành cảnh báo trong AuthService.
            'so_dien_thoai' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email này đã được đăng ký. Vui lòng đăng nhập hoặc dùng email khác.',
        ];
    }
}
