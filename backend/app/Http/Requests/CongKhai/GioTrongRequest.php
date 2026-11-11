<?php

namespace App\Http\Requests\CongKhai;

use App\Services\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** GET /caregivers/{id}/free-time?from=&to= — tối đa 31 ngày/lần (04 §2.5). Mặc định 14 ngày từ hôm nay. */
class GioTrongRequest extends FormRequest
{
    public const SO_NGAY_TOI_DA = 31;

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return ['to.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.'];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            [$tu, $den] = $this->khoang();
            if ($tu->diffInDays($den) + 1 > self::SO_NGAY_TOI_DA) {
                $v->errors()->add('to', 'Chỉ xem được tối đa '.self::SO_NGAY_TOI_DA.' ngày mỗi lần.');
            }
        }];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function khoang(): array
    {
        $tu = $this->filled('from')
            ? CarbonImmutable::parse($this->input('from'), BusinessTime::timezone())
            : BusinessTime::now()->startOfDay();

        $den = $this->filled('to')
            ? CarbonImmutable::parse($this->input('to'), BusinessTime::timezone())
            : $tu->addDays(13);

        return [$tu, $den];
    }
}
