<?php

namespace Database\Seeders;

use App\Models\PhuongXa;
use App\Models\TinhThanh;
use Illuminate\Database\Seeder;

/**
 * Địa giới mẫu, mô hình 2 cấp Tỉnh → Phường/Xã (02 §7): 3 tỉnh/thành + vài phường mỗi nơi.
 * Đủ để demo; dữ liệu đầy đủ cả nước có thể nạp sau qua import.
 */
class LocationSeeder extends Seeder
{
    public const DU_LIEU = [
        ['01', 'Hà Nội', ['Hoàn Kiếm', 'Ba Đình', 'Cầu Giấy', 'Đống Đa', 'Hai Bà Trưng', 'Tây Hồ', 'Thanh Xuân', 'Long Biên']],
        ['79', 'TP. Hồ Chí Minh', ['Sài Gòn', 'Bến Thành', 'Tân Định', 'Bàn Cờ', 'Xuân Hòa', 'Thủ Đức', 'Bình Thạnh', 'Gò Vấp']],
        ['48', 'Đà Nẵng', ['Hải Châu', 'Hòa Cường', 'Thanh Khê', 'An Khê', 'Sơn Trà', 'Ngũ Hành Sơn', 'Liên Chiểu']],
    ];

    public function run(): void
    {
        foreach (self::DU_LIEU as [$ma, $tenTinh, $dsPhuong]) {
            $tinh = TinhThanh::updateOrCreate(['ma_dinh_danh' => $ma], ['ten' => $tenTinh, 'dang_hoat_dong' => true]);

            foreach ($dsPhuong as $tenPhuong) {
                PhuongXa::updateOrCreate(
                    ['tinh_thanh_id' => $tinh->id, 'ten' => 'Phường '.$tenPhuong],
                    ['dang_hoat_dong' => true],
                );
            }
        }
    }
}
