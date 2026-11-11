<?php

namespace Tests\Concerns;

use App\Models\BangGiaDichVu;
use App\Models\DanhMucKyNang;
use App\Models\DonDatLich;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\TreNho;

/** Dữ liệu dùng chung cho feature test. */
trait TaoDuLieuMau
{
    protected function phuHuynh(): NguoiDung
    {
        return NguoiDung::factory()->phuHuynh()->create();
    }

    protected function nguoiGiuTre(): NguoiDung
    {
        return NguoiDung::factory()->nguoiGiuTre()->create();
    }

    /** Đăng nhập bằng Bearer token cho các request tiếp theo. */
    protected function dangNhap(NguoiDung $nguoiDung): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($nguoiDung->createToken('web')->plainTextToken);
    }

    protected function danhMuc(string $ten = 'Chăm sóc cơ bản', bool $dangHoatDong = true): DanhMucKyNang
    {
        return DanhMucKyNang::create(['ten' => $ten, 'nhom_ky_nang' => 'CHAM_SOC', 'dang_hoat_dong' => $dangHoatDong]);
    }

    protected function goiGia(NguoiGiuTre $gt, array $ghiDe = []): BangGiaDichVu
    {
        return $gt->bangGia()->create([
            'ten_goi_dich_vu' => 'Trông trẻ theo giờ',
            'loai_dich_vu' => 'CHAM_SOC',
            'don_vi_tinh' => 'THEO_GIO',
            'don_gia' => 120000,
            ...$ghiDe,
        ]);
    }

    /** Đơn tối thiểu hợp lệ với ràng buộc DB — chỉ dùng khi test cần "có đơn". */
    protected function donDatLich(TreNho $tre, NguoiGiuTre $gt, string $trangThai = 'PENDING', array $ghiDe = []): DonDatLich
    {
        $batDau = now()->addDays(3)->setTime(1, 0);

        return DonDatLich::create([
            'phu_huynh_id' => $tre->phu_huynh_id,
            'nguoi_giu_tre_id' => $gt->id,
            'tre_nho_id' => $tre->id,
            'trang_thai' => $trangThai,
            'thoi_gian_bat_dau' => $batDau,
            'thoi_gian_ket_thuc' => $batDau->copy()->addHours(2),
            'dia_chi_cham_soc' => '12 Trần Thái Tông, Hà Nội',
            'ten_goi_dich_vu_snapshot' => 'Trông trẻ theo giờ',
            'loai_dich_vu_snapshot' => 'CHAM_SOC',
            'don_vi_tinh_snapshot' => 'THEO_GIO',
            'don_gia_snapshot' => 120000,
            'so_luong_tinh_tien' => 2,
            'tong_tien' => 240000,
            'tien_coc' => 72000,
            'han_phan_hoi' => now()->addDay(),
            'ty_le_phi_nen_tang' => 10,
            'phi_nen_tang' => 24000,
            'tien_nguoi_giu_tre_nhan' => 216000,
            ...$ghiDe,
        ]);
    }
}
