<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycDocument extends Model
{
    protected $table = 'bang_cap_xac_thuc';

    protected $fillable = [
        'trang_thai_duyet',
        'admin_duyet_id',
        'ly_do_tu_choi',
        'thoi_diem_duyet',
    ];

    protected function casts(): array
    {
        return [
            'thoi_diem_duyet' => 'datetime',
        ];
    }

    public function caregiver(): BelongsTo
    {
        return $this->belongsTo(CaregiverProfile::class, 'nguoi_giu_tre_id');
    }
}
