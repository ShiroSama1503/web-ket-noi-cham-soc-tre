<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApplicationUser extends Model
{
    protected $table = 'nguoi_dung';

    protected $fillable = [
        'trang_thai',
    ];

    public function caregiverProfile(): HasOne
    {
        return $this->hasOne(CaregiverProfile::class, 'nguoi_dung_id');
    }
}
