<?php

namespace App\Http\Requests\HoSo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /auth/profile (03 §3.1–3.2). Chỉ cập nhật các trường được gửi lên.
 * Quan hệ tỉnh ↔ phường và số điện thoại (chuẩn hóa, trùng) kiểm tra trong HoSoService.
 */
class CapNhatHoSoRequest extends FormRequest
{
    public function rules(): array
    {
        $chung = [
            'ho_ten' => ['sometimes', 'required', 'string', 'max:255'],
            'so_dien_thoai' => ['sometimes', 'nullable', 'string', 'max:30'],
            'tinh_thanh_id' => ['sometimes', 'nullable', 'integer', Rule::exists('tinh_thanh', 'id')->where('dang_hoat_dong', true)],
            'phuong_xa_id' => ['sometimes', 'nullable', 'integer', Rule::exists('phuong_xa', 'id')->where('dang_hoat_dong', true)],
        ];

        if ($this->user()->laPhuHuynh()) {
            return $chung + [
                'dia_chi_chi_tiet' => ['sometimes', 'nullable', 'string', 'max:255'],
            ];
        }

        return $chung + [
            'gioi_thieu' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'kinh_nghiem_nam' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:80'],
            'dia_chi_lam_viec' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
