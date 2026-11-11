<?php

namespace App\Services;

use App\Models\CaiDatThanhToan;

class PaymentSettingsService
{
    /**
     * @return array{
     *     deposit_percent: float,
     *     platform_fee_percent: float,
     *     cancel_free_hours: int,
     *     cancel_late_hours: int,
     *     complaint_hours: int,
     *     cancel_late_percent: float,
     *     cancel_very_late_percent: float
     * }
     */
    public function hienTai(): array
    {
        $settings = CaiDatThanhToan::query()->find(1);

        if ($settings) {
            return [
                'deposit_percent' => $settings->ty_le_coc,
                'platform_fee_percent' => $settings->ty_le_phi_nen_tang,
                'cancel_free_hours' => $settings->gio_mien_phi_huy,
                'cancel_late_hours' => $settings->gio_huy_muon,
                'complaint_hours' => $settings->gio_khieu_nai,
                'cancel_late_percent' => $settings->ty_le_phi_huy_muon,
                'cancel_very_late_percent' => $settings->ty_le_phi_huy_sat_gio,
            ];
        }

        return [
            'deposit_percent' => (float) config('carenest.booking.deposit_percent', 30),
            'platform_fee_percent' => (float) config('carenest.escrow.platform_fee_percent', 10),
            'cancel_free_hours' => (int) config('carenest.cancel.free_hours', 24),
            'cancel_late_hours' => (int) config('carenest.cancel.late_hours', 4),
            'complaint_hours' => (int) config('carenest.escrow.complaint_hours', 24),
            'cancel_late_percent' => (float) config('carenest.cancel.fee_late_percent', 15),
            'cancel_very_late_percent' => (float) config('carenest.cancel.fee_very_late_percent', 30),
        ];
    }
}
