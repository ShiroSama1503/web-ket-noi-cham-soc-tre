<?php

namespace App\Models;

use App\Models\Concerns\LuuThoiGianUtc;
use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * Model gốc của CareNest. Mọi model nghiệp vụ kế thừa class này.
 */
abstract class Model extends EloquentModel
{
    use LuuThoiGianUtc;
}
