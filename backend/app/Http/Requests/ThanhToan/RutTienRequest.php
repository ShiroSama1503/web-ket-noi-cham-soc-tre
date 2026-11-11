<?php

namespace App\Http\Requests\ThanhToan;

use Illuminate\Foundation\Http\FormRequest;

/** POST /wallet/withdraw. */
class RutTienRequest extends FormRequest
{
    public function rules(): array
    {
        return ['amount' => ['required', 'integer', 'min:1']];
    }

    public function attributes(): array
    {
        return ['amount' => 'số tiền'];
    }
}
