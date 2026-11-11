<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\LoiNghiepVu;
use App\Http\Controllers\Controller;
use App\Http\Requests\ThanhToan\WebhookRequest;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

/**
 * POST /payments/webhook — ngân hàng MÔ PHỎNG báo có tiền vào (04 §2.7, 09 §2.3).
 * Xác thực bằng header X-Webhook-Secret = PAYMENT_WEBHOOK_SECRET. Idempotent theo bank_ref.
 */
class WebhookThanhToanController extends Controller
{
    public function __construct(private readonly PaymentService $thanhToan) {}

    public function __invoke(WebhookRequest $request): JsonResponse
    {
        $bimat = (string) config('carenest.payment.webhook_secret');

        if ($bimat === '' || ! hash_equals($bimat, (string) $request->header('X-Webhook-Secret'))) {
            throw new LoiNghiepVu('Webhook không hợp lệ.', 401, 'INVALID_WEBHOOK_SECRET');
        }

        $kq = $this->thanhToan->nhanChuyenKhoan(
            $request->input('transfer_content'),
            (int) $request->input('amount'),
            $request->input('bank_ref'),
            array_filter(['sender_account' => $request->input('sender_account')]),
        );

        return response()->json(['message' => 'OK', 'data' => $kq]);
    }
}
