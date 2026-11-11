<?php

namespace App\Http\Requests\NguoiGiuTre;

use App\Enums\LoaiGiayTo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * POST /caregiver/kyc (03 §5.2, 04 §2.9) — multipart.
 * cccd_front, cccd_back: JPG/PNG ≤ 5 MB. certificates[]: tối đa 5, JPG/PNG/PDF ≤ 10 MB;
 * certificate_types[i] (BANG_CAP|CHUNG_CHI, mặc định CHUNG_CHI), certificate_skill_ids[i] (kỹ năng của chính mình).
 */
class NopKycRequest extends FormRequest
{
    public function rules(): array
    {
        $nguoiGiuTreId = $this->user()->nguoiGiuTre->id;

        return [
            'cccd_front' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'cccd_back' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'certificates' => ['nullable', 'array', 'max:5'],
            'certificates.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'certificate_types' => ['nullable', 'array'],
            'certificate_types.*' => ['nullable', Rule::in(['BANG_CAP', 'CHUNG_CHI'])],
            'certificate_skill_ids' => ['nullable', 'array'],
            'certificate_skill_ids.*' => [
                'nullable', 'integer',
                Rule::exists('ky_nang_nguoi_giu_tre', 'id')->where('nguoi_giu_tre_id', $nguoiGiuTreId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'cccd_front.required' => 'Vui lòng tải lên ảnh CCCD mặt trước.',
            'cccd_back.required' => 'Vui lòng tải lên ảnh CCCD mặt sau.',
            'cccd_front.mimes' => 'Ảnh CCCD chỉ nhận định dạng JPG hoặc PNG.',
            'cccd_back.mimes' => 'Ảnh CCCD chỉ nhận định dạng JPG hoặc PNG.',
            'cccd_front.max' => 'Ảnh CCCD không được lớn hơn 5 MB.',
            'cccd_back.max' => 'Ảnh CCCD không được lớn hơn 5 MB.',
            'certificates.max' => 'Chỉ được tải lên tối đa 5 bằng cấp/chứng chỉ.',
            'certificates.*.mimes' => 'Bằng cấp/chứng chỉ chỉ nhận ảnh JPG, PNG hoặc PDF.',
            'certificates.*.max' => 'Mỗi bằng cấp/chứng chỉ không được lớn hơn 10 MB.',
            'certificate_skill_ids.*.exists' => 'Kỹ năng liên quan không có trong hồ sơ của bạn.',
        ];
    }

    /** @return list<array{file: UploadedFile, loai: LoaiGiayTo, ky_nang_id: ?int}> */
    public function chungChi(): array
    {
        $loai = $this->input('certificate_types', []);
        $kyNang = $this->input('certificate_skill_ids', []);

        return collect($this->file('certificates', []))
            ->values()
            ->map(fn ($file, $i) => [
                'file' => $file,
                'loai' => LoaiGiayTo::from($loai[$i] ?? 'CHUNG_CHI'),
                'ky_nang_id' => isset($kyNang[$i]) && $kyNang[$i] !== '' ? (int) $kyNang[$i] : null,
            ])
            ->all();
    }
}
