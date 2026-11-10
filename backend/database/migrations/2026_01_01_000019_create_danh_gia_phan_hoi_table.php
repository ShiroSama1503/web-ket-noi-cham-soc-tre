<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * danh_gia_phan_hoi: đánh giá 2 chiều sau ca (02_DATABASE §5.21).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_gia_phan_hoi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_dat_lich_id')->constrained('don_dat_lich')->restrictOnDelete();
            $table->foreignId('nguoi_danh_gia_id')->constrained('nguoi_dung')->restrictOnDelete();
            $table->foreignId('nguoi_duoc_danh_gia_id')->constrained('nguoi_dung')->restrictOnDelete();
            $table->smallInteger('diem_tong');
            $table->smallInteger('diem_an_toan')->nullable();
            $table->smallInteger('diem_chuyen_mon')->nullable();
            $table->smallInteger('diem_thai_do')->nullable();
            $table->text('nhan_xet')->nullable();
            $table->timestampsTz();

            $table->unique(['don_dat_lich_id', 'nguoi_danh_gia_id']);
        });

        foreach ([
            'khac_nguoi'      => 'nguoi_danh_gia_id <> nguoi_duoc_danh_gia_id',
            'diem_tong'       => 'diem_tong BETWEEN 1 AND 5',
            'diem_an_toan'    => 'diem_an_toan BETWEEN 1 AND 5',
            'diem_chuyen_mon' => 'diem_chuyen_mon BETWEEN 1 AND 5',
            'diem_thai_do'    => 'diem_thai_do BETWEEN 1 AND 5',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE danh_gia_phan_hoi ADD CONSTRAINT danh_gia_phan_hoi_{$name}_check CHECK ({$expr})");
        }

        DB::statement('CREATE INDEX danh_gia_phan_hoi_duoc_danh_gia_index
            ON danh_gia_phan_hoi (nguoi_duoc_danh_gia_id, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_gia_phan_hoi');
    }
};
