<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * btree_gist: cho phép dùng toán tử "=" trên cột số trong index GiST,
 * cần cho ràng buộc EXCLUDE chống trùng ca ở don_dat_lich (02_DATABASE §5.14).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
    }

    public function down(): void
    {
        DB::statement('DROP EXTENSION IF EXISTS btree_gist');
    }
};
