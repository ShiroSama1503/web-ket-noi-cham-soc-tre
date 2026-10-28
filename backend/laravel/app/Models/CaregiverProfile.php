<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaregiverProfile extends Model
{
    protected $table = 'nguoi_giu_tre';

    public function applicationUser(): BelongsTo
    {
        return $this->belongsTo(ApplicationUser::class, 'nguoi_dung_id');
    }
}
