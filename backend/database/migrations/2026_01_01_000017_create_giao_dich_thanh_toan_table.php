<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * giao_dich_thanh_toan: sổ giao dịch (02_DATABASE §5.18, 09 §9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('giao_dich_thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_dat_lich_id')->nullable()->constrained('don_dat_lich')->restrictOnDelete();
            $table->foreignId('lich_dinh_ky_id')->nullable()->constrained('lich_dinh_ky')->restrictOnDelete();
            $table->smallInteger('dot_thanh_toan')->nullable();
            $table->foreignId('nguoi_thanh_toan_id')->nullable()->constrained('nguoi_dung')->restrictOnDelete();
            $table->foreignId('nguoi_nhan_id')->nullable()->constrained('nguoi_dung')->restrictOnDelete();
            $table->string('loai_giao_dich', 20);
            $table->string('nha_cung_cap', 40)->default('QR_WEBHOOK');
            $table->string('ma_giao_dich_noi_bo', 100)->unique();
            $table->string('ma_doi_soat_ngan_hang', 150)->nullable()->unique(); // idempotent webhook
            $table->decimal('so_tien', 14, 0);
            $table->string('don_vi_tien', 3)->default('VND');
            $table->string('trang_thai', 20)->default('PENDING');
            $table->jsonb('du_lieu_webhook')->nullable();
            $table->timestampTz('thoi_diem_thanh_toan')->nullable();
            $table->timestampsTz();

            $table->index(['don_dat_lich_id', 'trang_thai']);
            $table->index(['lich_dinh_ky_id', 'dot_thanh_toan', 'trang_thai']);
        });

        DB::statement('CREATE INDEX giao_dich_thanh_toan_created_at_index
            ON giao_dich_thanh_toan (created_at DESC)');

        foreach ([
            'loai'         => "loai_giao_dich IN ('DAT_COC','THANH_TOAN_CON_LAI','THANH_TOAN_TOAN_BO','HOAN_TIEN',"
                            . "'GIAI_NGAN','PHI_NEN_TANG','BOI_THUONG_HUY','RUT_TIEN','NAP_VI')",
            'nha_cung_cap' => "nha_cung_cap IN ('QR_WEBHOOK','BANK_TRANSFER','VI_CARENEST','NOI_BO','MANUAL')",
            'so_tien'      => 'so_tien > 0',
            'don_vi_tien'  => "don_vi_tien = 'VND'",
            'trang_thai'   => "trang_thai IN ('PENDING','SUCCEEDED','FAILED','REFUNDED','CANCELLED','CHUA_XAC_DINH')",
            'doi_tuong'    => 'don_dat_lich_id IS NOT NULL OR (lich_dinh_ky_id IS NOT NULL AND dot_thanh_toan IS NOT NULL)',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE giao_dich_thanh_toan ADD CONSTRAINT giao_dich_thanh_toan_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('giao_dich_thanh_toan');
    }
};
