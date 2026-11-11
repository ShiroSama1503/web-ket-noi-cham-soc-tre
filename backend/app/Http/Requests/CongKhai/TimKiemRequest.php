<?php

namespace App\Http\Requests\CongKhai;

use App\Enums\LoaiDichVu;
use App\Http\Requests\Concerns\DocNhuCauLich;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /caregivers (03 §4.2, §7.4). */
class TimKiemRequest extends FormRequest
{
    use DocNhuCauLich;

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'skill_id' => ['nullable', 'integer'],
            'province_id' => ['nullable', 'integer'],
            'ward_id' => ['nullable', 'integer'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            // Chỉ so với price_min khi có gửi — nếu không `gte` luôn báo lỗi.
            'price_max' => ['nullable', 'integer', 'min:0', Rule::when($this->filled('price_min'), 'gte:price_min')],
            'service_type' => ['nullable', Rule::enum(LoaiDichVu::class)],
            'min_rating' => ['nullable', 'numeric', 'between:0,5'],
            'sort' => ['nullable', 'in:price_asc,price_desc,experience,schedule_fit'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            ...$this->quyTacNhuCauLich(),
        ];
    }

    public function messages(): array
    {
        return $this->thongBaoNhuCauLich() + [
            'price_max.gte' => 'Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.',
        ];
    }

    /** Bộ lọc đã chuẩn hóa cho CaregiverSearchService::timKiem(). */
    public function boLoc(): array
    {
        $soHoacNull = fn (string $k) => $this->filled($k) ? (int) $this->input($k) : null;

        return [
            'search' => $this->filled('search') ? trim($this->input('search')) : null,
            'skill_id' => $soHoacNull('skill_id'),
            'province_id' => $soHoacNull('province_id'),
            'ward_id' => $soHoacNull('ward_id'),
            'price_min' => $soHoacNull('price_min'),
            'price_max' => $soHoacNull('price_max'),
            'service_type' => $this->input('service_type') ?: null,
            'min_rating' => $this->filled('min_rating') ? (float) $this->input('min_rating') : null,
            'need' => $this->nhuCauLich(),
            'sort' => $this->input('sort') ?: null,
            'page' => (int) $this->input('page', 1),
            'per_page' => (int) $this->input('per_page', 12),
        ];
    }
}
