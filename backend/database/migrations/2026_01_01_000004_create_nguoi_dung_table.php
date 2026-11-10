<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * nguoi_dung: tài khoản người dùng ứng dụng (02_DATABASE §5.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nguoi_dung', function (Blueprint $table) {
            $table->id();
            $table->string('ho_ten');
            $table->string('email')->unique();
            $table->string('mat_khau');
            $table->timestampTz('email_verified_at')->nullable();
            $table->rememberToken();
            $table->string('so_dien_thoai', 20)->nullable()->unique();
            $table->string('vai_tro', 20);
            $table->string('trang_thai', 20)->default('ACTIVE');
            $table->text('ly_do_khoa')->nullable();
            $table->timestampTz('lan_dang_nhap_cuoi')->nullable();
            $table->decimal('so_du_vi', 14, 0)->default(0);
            $table->timestampsTz();

            $table->index(['vai_tro', 'trang_thai']);
        });

        foreach ([
            'email_lower' => 'email = lower(email)',
            'vai_tro'     => "vai_tro IN ('PHU_HUYNH','NGUOI_GIU_TRE')",
            'trang_thai'  => "trang_thai IN ('ACTIVE','SUSPENDED','INACTIVE')",
            'so_du_vi'    => 'so_du_vi >= 0',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE nguoi_dung ADD CONSTRAINT nguoi_dung_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nguoi_dung');
    }
};
