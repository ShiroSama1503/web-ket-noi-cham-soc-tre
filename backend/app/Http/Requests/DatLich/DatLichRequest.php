<?php

namespace App\Http\Requests\DatLich;

use App\Enums\PhuongThucThanhToan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /bookings và POST /bookings/quote (03 §8.2 #1 — kiểm tra kiểu dữ liệu).
 * Các kiểm tra nghiệp vụ #2–#13 nằm trong BookingService.
 */
class DatLichRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nguoi_giu_tre_id' => ['required', 'integer'],
            'tre_nho_id' => ['required', 'integer'],
            'bang_gia_dich_vu_id' => ['required', 'integer'],
            'thoi_gian_bat_dau' => ['required', 'string', 'date'],
            'thoi_gian_ket_thuc' => ['required', 'string', 'date'],
            // Chuỗi định kỳ luôn thanh toán toàn bộ theo đợt → không bắt buộc chọn.
            'phuong_thuc_thanh_toan' => ['required_without:lap_lai_so_tuan', 'nullable', Rule::enum(PhuongThucThanhToan::class)],
            'lap_lai_so_tuan' => ['nullable', 'integer', 'min:2', 'max:'.(int) config('carenest.booking.series_max_weeks', 12)],
            'dia_chi_cham_soc' => ['nullable', 'string', 'max:500'],
            'ghi_chu_yeu_cau' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'phuong_thuc_thanh_toan.required_without' => 'Vui lòng chọn Đặt cọc hoặc Thanh toán toàn bộ.',
            'lap_lai_so_tuan.min' => 'Lịch định kỳ phải từ 2 tuần trở lên.',
            'lap_lai_so_tuan.max' => 'Lịch định kỳ tối đa :max tuần.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nguoi_giu_tre_id' => 'người giữ trẻ',
            'tre_nho_id' => 'bé',
            'bang_gia_dich_vu_id' => 'gói dịch vụ',
            'thoi_gian_bat_dau' => 'thời gian bắt đầu',
            'thoi_gian_ket_thuc' => 'thời gian kết thúc',
            'phuong_thuc_thanh_toan' => 'phương thức thanh toán',
            'lap_lai_so_tuan' => 'số tuần lặp lại',
            'dia_chi_cham_soc' => 'địa chỉ chăm sóc',
            'ghi_chu_yeu_cau' => 'ghi chú',
        ];
    }
}
