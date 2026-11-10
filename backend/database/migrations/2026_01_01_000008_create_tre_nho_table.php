<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * tre_nho: hồ sơ trẻ, dữ liệu nhạy cảm, soft delete (02_DATABASE §5.7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tre_nho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phu_huynh_id')->index()->constrained('phu_huynh')->restrictOnDelete();
            $table->string('ho_ten');
            $table->date('ngay_sinh')->nullable();
            $table->string('gioi_tinh', 20)->nullable();
            $table->string('nhom_mau', 10)->nullable();
            $table->text('di_ung')->nullable();
            $table->text('tinh_cach')->nullable();
            $table->text('so_thich')->nullable();
            $table->text('luu_y_dac_biet')->nullable();
            $table->softDeletesTz();
            $table->timestampsTz();

            // Đích của FK kép (tre_nho_id, phu_huynh_id): trẻ phải thuộc đúng phụ huynh.
            $table->unique(['id', 'phu_huynh_id']);
        });

        foreach ([
            'gioi_tinh' => "gioi_tinh IN ('NAM','NU','KHAC','CHUA_RO')",
            'nhom_mau'  => "nhom_mau IN ('A','B','AB','O','CHUA_RO')",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE tre_nho ADD CONSTRAINT tre_nho_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tre_nho');
    }
};
