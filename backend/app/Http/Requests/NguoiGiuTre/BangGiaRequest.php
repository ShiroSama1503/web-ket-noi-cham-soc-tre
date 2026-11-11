<?php

namespace App\Http\Requests\NguoiGiuTre;

use App\Enums\DonViTinh;
use App\Enums\LoaiDichVu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /caregiver/services, PUT /caregiver/services/{id} (+ dang_hoat_dong bắt buộc) — 03 §6. */
class BangGiaRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'ten_goi_dich_vu' => ['required', 'string', 'max:180'],
            'loai_dich_vu' => ['required', Rule::enum(LoaiDichVu::class)],
            'don_vi_tinh' => ['required', Rule::enum(DonViTinh::class)],
            // NUMERIC(14,0): tối đa 99.999.999.999.999 — giới hạn hợp lý 100 triệu/đơn vị.
            'don_gia' => ['required', 'integer', 'min:1', 'max:100000000'],
            'mo_ta' => ['nullable', 'string', 'max:2000'],
            'danh_muc_ky_nang_id' => ['nullable', 'integer', Rule::exists('danh_muc_ky_nang', 'id')],
        ];

        if ($this->isMethod('PUT')) {
            $rules['dang_hoat_dong'] = ['required', 'boolean'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'ten_goi_dich_vu' => 'tên gói dịch vụ',
            'loai_dich_vu' => 'loại dịch vụ',
            'don_vi_tinh' => 'đơn vị tính',
            'don_gia' => 'đơn giá',
            'mo_ta' => 'mô tả',
            'danh_muc_ky_nang_id' => 'kỹ năng',
            'dang_hoat_dong' => 'trạng thái hoạt động',
        ];
    }
}
