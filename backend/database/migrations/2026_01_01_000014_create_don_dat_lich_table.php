<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * don_dat_lich: đơn đặt lịch, bảng trung tâm (02_DATABASE §5.14) + escrow (09).
 * Ràng buộc "cùng một ngày giờ VN" giữa bắt đầu / kết thúc kiểm tra ở service, không ở DB.
 */
return new class extends Migration
{
    private const TRANG_THAI = "'PENDING','ACCEPTED','CONFIRMED','REJECTED','IN_PROGRESS',"
        . "'WAITING_PARENT_CONFIRMATION','DISPUTED','COMPLETED','CANCELLED'";

    public function up(): void
    {
        Schema::create('don_dat_lich', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phu_huynh_id')->constrained('phu_huynh')->restrictOnDelete();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->unsignedBigInteger('tre_nho_id');
            $table->unsignedBigInteger('bang_gia_dich_vu_id')->nullable();
            $table->foreignId('lich_dinh_ky_id')->nullable()->constrained('lich_dinh_ky')->restrictOnDelete();
            $table->smallInteger('so_thu_tu_buoi')->nullable();
            $table->smallInteger('dot_thanh_toan')->nullable();
            $table->string('trang_thai', 32)->default('PENDING');
            $table->timestampTz('thoi_gian_bat_dau');
            $table->timestampTz('thoi_gian_ket_thuc');
            $table->string('dia_chi_cham_soc');
            $table->text('ghi_chu_yeu_cau')->nullable();
            $table->text('ly_do_tu_choi')->nullable();
            $table->text('ly_do_huy')->nullable();

            // Snapshot giá lúc đặt
            $table->string('ten_goi_dich_vu_snapshot', 180);
            $table->string('loai_dich_vu_snapshot', 20);
            $table->string('don_vi_tinh_snapshot', 20);
            $table->decimal('don_gia_snapshot', 14, 0);
            $table->decimal('so_luong_tinh_tien', 8, 2);
            $table->decimal('tong_tien', 14, 0);
            $table->decimal('ty_le_coc', 5, 2)->default(30);
            $table->decimal('tien_coc', 14, 0);

            $table->timestampTz('han_phan_hoi');
            $table->timestampTz('thoi_diem_chap_nhan')->nullable();

            // Escrow (09)
            $table->string('phuong_thuc_thanh_toan', 10)->default('COC');
            $table->timestampTz('han_thanh_toan_coc')->nullable();
            $table->timestampTz('han_thanh_toan_con_lai')->nullable();
            $table->string('trang_thai_tam_giu', 25)->default('CHUA_THANH_TOAN');
            $table->decimal('so_tien_da_tra', 14, 0)->default(0);
            $table->decimal('ty_le_phi_nen_tang', 5, 2);
            $table->decimal('phi_nen_tang', 14, 0);
            $table->decimal('tien_nguoi_giu_tre_nhan', 14, 0);
            $table->decimal('phi_huy', 14, 0)->nullable();
            $table->decimal('so_tien_hoan', 14, 0)->nullable();
            $table->string('ben_huy', 15)->nullable();
            $table->timestampTz('thoi_diem_giai_ngan')->nullable();

            $table->timestampTz('thoi_diem_bat_dau_thuc_te')->nullable();
            $table->timestampTz('thoi_diem_ket_thuc_thuc_te')->nullable();
            $table->boolean('phu_huynh_xac_nhan_hoan_tat')->default(false);
            $table->timestampTz('thoi_diem_xac_nhan_hoan_tat')->nullable();
            $table->timestampsTz();

            $table->foreign(['tre_nho_id', 'phu_huynh_id'])
                ->references(['id', 'phu_huynh_id'])->on('tre_nho')->restrictOnDelete();
            $table->foreign(['bang_gia_dich_vu_id', 'nguoi_giu_tre_id'])
                ->references(['id', 'nguoi_giu_tre_id'])->on('bang_gia_dich_vu')->restrictOnDelete();

            $table->index(['nguoi_giu_tre_id', 'trang_thai', 'thoi_gian_bat_dau']);
            $table->index(['trang_thai', 'thoi_gian_bat_dau']);
            $table->index(['lich_dinh_ky_id', 'so_thu_tu_buoi']);
        });

        DB::statement('CREATE INDEX don_dat_lich_phu_huynh_bat_dau_index
            ON don_dat_lich (phu_huynh_id, thoi_gian_bat_dau DESC)');

        foreach ([
            'trang_thai'          => 'trang_thai IN (' . self::TRANG_THAI . ')',
            'khoang_thoi_gian'    => 'thoi_gian_bat_dau < thoi_gian_ket_thuc',
            'dia_chi'             => "BTRIM(dia_chi_cham_soc) <> ''",
            'loai_dich_vu'        => "loai_dich_vu_snapshot IN ('CHAM_SOC','GIA_SU','KY_NANG','KET_HOP')",
            'don_vi_tinh'         => "don_vi_tinh_snapshot IN ('THEO_GIO','THEO_NGAY','THEO_BUOI')",
            'don_gia'             => 'don_gia_snapshot > 0',
            'so_luong'            => 'so_luong_tinh_tien > 0',
            'tong_tien'           => 'tong_tien >= 0',
            'ty_le_coc'           => 'ty_le_coc BETWEEN 20 AND 30',
            'tien_coc'            => 'tien_coc >= 0',
            'phuong_thuc'         => "phuong_thuc_thanh_toan IN ('COC','TOAN_BO')",
            'trang_thai_tam_giu'  => "trang_thai_tam_giu IN ('CHUA_THANH_TOAN','DA_COC','DA_THANH_TOAN_DU','CHO_GIAI_NGAN',"
                                   . "'TRANH_CHAP','DA_GIAI_NGAN','GIAI_NGAN_MOT_PHAN','DA_HOAN_TIEN','DA_XU_LY_HUY')",
            'so_tien_da_tra'      => 'so_tien_da_tra BETWEEN 0 AND tong_tien',
            'ty_le_phi'           => 'ty_le_phi_nen_tang BETWEEN 0 AND 30',
            'phi_nen_tang'        => 'phi_nen_tang >= 0 AND tien_nguoi_giu_tre_nhan >= 0',
            'phi_huy'             => 'phi_huy IS NULL OR phi_huy >= 0',
            'so_tien_hoan'        => 'so_tien_hoan IS NULL OR so_tien_hoan >= 0',
            'ben_huy'             => "ben_huy IN ('PHU_HUYNH','NGUOI_GIU_TRE','SYSTEM','ADMIN')",
            'thuc_te'             => 'thoi_diem_bat_dau_thuc_te <= thoi_diem_ket_thuc_thuc_te',
            'dinh_ky'             => '(lich_dinh_ky_id IS NULL) = (so_thu_tu_buoi IS NULL)',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE don_dat_lich ADD CONSTRAINT don_dat_lich_{$name}_check CHECK ({$expr})");
        }

        // Chống trùng ca: một người giữ trẻ không có 2 đơn đã nhận chồng giờ nhau.
        // PENDING được phép chồng nhau. Vi phạm → SQLSTATE 23P01, backend trả 409.
        DB::statement("ALTER TABLE don_dat_lich
            ADD CONSTRAINT don_dat_lich_khong_trung_lich
            EXCLUDE USING GIST (
                nguoi_giu_tre_id WITH =,
                tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)') WITH &&
            )
            WHERE (trang_thai IN ('ACCEPTED','CONFIRMED','IN_PROGRESS','WAITING_PARENT_CONFIRMATION'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('don_dat_lich');
    }
};
