<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hồ sơ phụ huynh (02_DATABASE §5.5) và người giữ trẻ / gia sư (§5.6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phu_huynh', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_dung_id')->unique()->constrained('nguoi_dung')->restrictOnDelete();
            $table->foreignId('tinh_thanh_id')->nullable()->constrained('tinh_thanh')->nullOnDelete();
            $table->unsignedBigInteger('phuong_xa_id')->nullable();
            $table->string('dia_chi_chi_tiet')->nullable();
            $table->text('anh_dai_dien')->nullable();
            $table->string('noi_nhan_hoan_tien', 20)->default('VI');
            $table->string('ten_ngan_hang', 100)->nullable();
            $table->string('chu_tai_khoan', 150)->nullable();
            $table->text('so_tai_khoan_ma_hoa')->nullable(); // encrypted cast
            $table->timestampsTz();

            $table->foreign(['phuong_xa_id', 'tinh_thanh_id'])
                ->references(['id', 'tinh_thanh_id'])->on('phuong_xa')->restrictOnDelete();
        });

        foreach ([
            'phuong_xa_tinh'     => 'phuong_xa_id IS NULL OR tinh_thanh_id IS NOT NULL',
            'noi_nhan_hoan_tien' => "noi_nhan_hoan_tien IN ('VI','NGAN_HANG')",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE phu_huynh ADD CONSTRAINT phu_huynh_{$name}_check CHECK ({$expr})");
        }

        Schema::create('nguoi_giu_tre', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_dung_id')->unique()->constrained('nguoi_dung')->restrictOnDelete();
            $table->foreignId('tinh_thanh_id')->nullable()->constrained('tinh_thanh')->nullOnDelete();
            $table->unsignedBigInteger('phuong_xa_id')->nullable();
            $table->text('gioi_thieu')->nullable();
            $table->smallInteger('kinh_nghiem_nam')->default(0);
            $table->text('dia_chi_lam_viec')->nullable();
            $table->string('trang_thai_kyc', 20)->default('NOT_SUBMITTED');
            $table->decimal('diem_danh_gia_tb', 3, 2)->default(0);
            $table->integer('so_luot_danh_gia')->default(0);
            $table->text('anh_dai_dien')->nullable();
            $table->string('ten_ngan_hang', 100)->nullable();
            $table->string('chu_tai_khoan', 150)->nullable();
            $table->text('so_tai_khoan_ma_hoa')->nullable(); // encrypted cast, API chỉ trả 4 số cuối
            $table->string('trang_thai_nhan_viec', 20)->default('DANG_NHAN');
            $table->date('tam_ngung_den')->nullable();
            $table->string('ghi_chu_lich')->nullable();
            $table->smallInteger('dat_truoc_toi_thieu_gio')->default(3);
            $table->smallInteger('dat_truoc_toi_da_tuan')->default(8);
            $table->smallInteger('nghi_giua_ca_phut')->default(30);
            $table->timestampsTz();

            $table->foreign(['phuong_xa_id', 'tinh_thanh_id'])
                ->references(['id', 'tinh_thanh_id'])->on('phuong_xa')->restrictOnDelete();
        });

        foreach ([
            'phuong_xa_tinh'          => 'phuong_xa_id IS NULL OR tinh_thanh_id IS NOT NULL',
            'kinh_nghiem_nam'         => 'kinh_nghiem_nam >= 0',
            'trang_thai_kyc'          => "trang_thai_kyc IN ('NOT_SUBMITTED','PENDING','VERIFIED','REJECTED')",
            'diem_danh_gia_tb'        => 'diem_danh_gia_tb BETWEEN 0 AND 5',
            'so_luot_danh_gia'        => 'so_luot_danh_gia >= 0',
            'trang_thai_nhan_viec'    => "trang_thai_nhan_viec IN ('DANG_NHAN','TAM_NGUNG')",
            'dat_truoc_toi_thieu_gio' => 'dat_truoc_toi_thieu_gio BETWEEN 0 AND 72',
            'dat_truoc_toi_da_tuan'   => 'dat_truoc_toi_da_tuan BETWEEN 1 AND 12',
            'nghi_giua_ca_phut'       => 'nghi_giua_ca_phut BETWEEN 0 AND 120 AND nghi_giua_ca_phut % 15 = 0',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE nguoi_giu_tre ADD CONSTRAINT nguoi_giu_tre_{$name}_check CHECK ({$expr})");
        }

        DB::statement('CREATE INDEX nguoi_giu_tre_tim_kiem_index
            ON nguoi_giu_tre (trang_thai_kyc, tinh_thanh_id, phuong_xa_id, diem_danh_gia_tb DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('nguoi_giu_tre');
        Schema::dropIfExists('phu_huynh');
    }
};
