<?php

namespace App\Http\Requests\ThanhToan;

use Illuminate\Foundation\Http\FormRequest;

/** POST /payments/webhook — mô phỏng ngân hàng (04 §2.7). */
class WebhookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'transfer_content' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'bank_ref' => ['required', 'string', 'max:150'],
            'sender_account' => ['nullable', 'string', 'max:50'],
        ];
    }
}
