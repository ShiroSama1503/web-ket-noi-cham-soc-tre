<?php

namespace App\Services;

use App\Models\CaregiverProfile;
use App\Models\KycDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KycReviewService
{
    private const REQUIRED_DOCUMENT_TYPES = [
        'CCCD_MAT_TRUOC',
        'CCCD_MAT_SAU',
    ];

    public function approve(KycDocument $document, User $admin): void
    {
        DB::transaction(function () use ($document, $admin): void {
            $lockedDocument = KycDocument::query()
                ->lockForUpdate()
                ->findOrFail($document->getKey());

            $this->ensurePending($lockedDocument);

            $lockedDocument->forceFill([
                'trang_thai_duyet' => 'APPROVED',
                'admin_duyet_id' => $admin->getKey(),
                'ly_do_tu_choi' => null,
                'thoi_diem_duyet' => now(),
            ])->save();

            $this->refreshCaregiverStatus($lockedDocument->nguoi_giu_tre_id);
        });
    }

    public function reject(KycDocument $document, User $admin, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'ly_do_tu_choi' => 'Vui lòng nhập lý do từ chối.',
            ]);
        }

        DB::transaction(function () use ($document, $admin, $reason): void {
            $lockedDocument = KycDocument::query()
                ->lockForUpdate()
                ->findOrFail($document->getKey());

            $this->ensurePending($lockedDocument);

            $lockedDocument->forceFill([
                'trang_thai_duyet' => 'REJECTED',
                'admin_duyet_id' => $admin->getKey(),
                'ly_do_tu_choi' => $reason,
                'thoi_diem_duyet' => now(),
            ])->save();

            $this->refreshCaregiverStatus($lockedDocument->nguoi_giu_tre_id);
        });
    }

    private function ensurePending(KycDocument $document): void
    {
        if ($document->trang_thai_duyet !== 'PENDING') {
            throw ValidationException::withMessages([
                'record' => 'Hồ sơ này đã được xử lý trước đó.',
            ]);
        }
    }

    private function refreshCaregiverStatus(int $caregiverId): void
    {
        $caregiver = CaregiverProfile::query()
            ->lockForUpdate()
            ->findOrFail($caregiverId);

        $documents = DB::table('bang_cap_xac_thuc')
            ->where('nguoi_giu_tre_id', $caregiverId);

        if ((clone $documents)->where('trang_thai_duyet', 'REJECTED')->exists()) {
            $caregiver->forceFill(['trang_thai_kyc' => 'REJECTED'])->save();

            return;
        }

        $approvedTypes = (clone $documents)
            ->where('trang_thai_duyet', 'APPROVED')
            ->distinct()
            ->pluck('loai_giay_to')
            ->all();

        $allDocumentsApproved = ! (clone $documents)
            ->where('trang_thai_duyet', '!=', 'APPROVED')
            ->exists();
        $requiredDocumentsApproved = count(array_diff(self::REQUIRED_DOCUMENT_TYPES, $approvedTypes)) === 0;

        $status = $allDocumentsApproved && $requiredDocumentsApproved
            ? 'VERIFIED'
            : 'PENDING';

        $caregiver->forceFill(['trang_thai_kyc' => $status])->save();
    }
}
