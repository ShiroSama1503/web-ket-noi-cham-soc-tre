<?php

namespace App\Filament\Resources\PaymentTransactions\Pages;

use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentTransactions extends ListRecords
{
    protected static string $resource = PaymentTransactionResource::class;

    public function getSubheading(): ?string
    {
        return 'Lưu ý: thanh toán đang ở chế độ mô phỏng / chuyển khoản thủ công. Chỉ xác nhận giao dịch sau khi đã kiểm tra ngân hàng.';
    }
}
