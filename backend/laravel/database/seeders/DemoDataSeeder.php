<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tinh thanh & Phuong xa
        $tinhThanhId = DB::table('tinh_thanh')->where('ma_dinh_danh', 'SG')->value('id');
        if (!$tinhThanhId) {
            $tinhThanhId = DB::table('tinh_thanh')->insertGetId([
                'ma_dinh_danh' => 'SG',
                'ten' => 'TP. Hồ Chí Minh',
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $phuongXa1 = DB::table('phuong_xa')->where('ten', 'Phường Bến Nghé (Quận 1)')->value('id');
        if (!$phuongXa1) {
            $phuongXa1 = DB::table('phuong_xa')->insertGetId([
                'tinh_thanh_id' => $tinhThanhId,
                'ma_dinh_danh' => 'SG-BN',
                'ten' => 'Phường Bến Nghé (Quận 1)',
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $phuongXa2 = DB::table('phuong_xa')->where('ten', 'Phường Võ Thị Sáu (Quận 3)')->value('id');
        if (!$phuongXa2) {
            $phuongXa2 = DB::table('phuong_xa')->insertGetId([
                'tinh_thanh_id' => $tinhThanhId,
                'ma_dinh_danh' => 'SG-VTS',
                'ten' => 'Phường Võ Thị Sáu (Quận 3)',
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Cap nhat Caregiver 1 (Cô Thu Hà)
        $cg1User = DB::table('nguoi_dung')->where('email', 'ham90997@gmail.com')->first();
        if ($cg1User) {
            DB::table('nguoi_dung')->where('id', $cg1User->id)->update([
                'ho_ten' => 'Cô Nguyễn Thu Hà',
                'so_dien_thoai' => '0988 123 456',
                'vai_tro' => 'NGUOI_GIU_TRE',
                'trang_thai' => 'ACTIVE',
                'updated_at' => now(),
            ]);

            DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $cg1User->id)->update([
                'tinh_thanh_id' => $tinhThanhId,
                'phuong_xa_id' => $phuongXa2,
                'gioi_thieu' => 'Cử nhân Giáo dục Mầm non - ĐH Sư Phạm TP.HCM, sở hữu chứng chỉ sơ cấp cứu CPR nhi khoa và phương pháp Montessori. Hơn 5 năm kinh nghiệm đồng hành chăm sóc và giáo dục sớm cho các bé từ 1 - 6 tuổi.',
                'kinh_nghiem_nam' => 5,
                'dia_chi_lam_viec' => 'Quận 1, Quận 3, Bình Thạnh, TP.HCM',
                'trang_thai_kyc' => 'VERIFIED',
                'diem_danh_gia_tb' => 4.95,
                'so_luot_danh_gia' => 38,
                'anh_dai_dien' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=300',
                'ten_ngan_hang' => 'Vietcombank',
                'chu_tai_khoan' => 'NGUYEN THU HA',
                'updated_at' => now(),
            ]);

            $cg1Profile = DB::table('nguoi_giu_tre')->where('nguoi_dung_id', $cg1User->id)->first();
            if ($cg1Profile) {
                // Link skills
                $skills = DB::table('danh_muc_ky_nang')->get();
                foreach ($skills as $skill) {
                    $exists = DB::table('ky_nang_nguoi_giu_tre')
                        ->where('nguoi_giu_tre_id', $cg1Profile->id)
                        ->where('danh_muc_ky_nang_id', $skill->id)
                        ->exists();

                    if (!$exists) {
                        DB::table('ky_nang_nguoi_giu_tre')->insert([
                            'nguoi_giu_tre_id' => $cg1Profile->id,
                            'danh_muc_ky_nang_id' => $skill->id,
                            'muc_do' => 'NANG_CAO',
                            'kinh_nghiem_nam' => 5,
                            'mo_ta_kinh_nghiem' => 'Thực hành chuyên sâu trong các trường quốc tế và gia đình.',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Add pricing
                $priceExists = DB::table('bang_gia_dich_vu')
                    ->where('nguoi_giu_tre_id', $cg1Profile->id)
                    ->exists();

                if (!$priceExists) {
                    DB::table('bang_gia_dich_vu')->insert([
                        [
                            'nguoi_giu_tre_id' => $cg1Profile->id,
                            'danh_muc_ky_nang_id' => 2,
                            'ten_goi_dich_vu' => 'Chăm sóc & Giáo dục sớm theo giờ',
                            'loai_dich_vu' => 'CHAM_SOC',
                            'mo_ta' => 'Chăm sóc toàn diện, cho bé ăn uống, vệ sinh, vui chơi và rèn luyện kỹ năng tự lập.',
                            'don_vi_tinh' => 'THEO_GIO',
                            'don_gia' => 120000,
                            'dang_hoat_dong' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        [
                            'nguoi_giu_tre_id' => $cg1Profile->id,
                            'danh_muc_ky_nang_id' => 4,
                            'ten_goi_dich_vu' => 'Kèm tiếng Anh giao tiếp mầm non',
                            'loai_dich_vu' => 'GIA_SU',
                            'mo_ta' => 'Học tiếng Anh qua bài hát, flashcard và giao tiếp tương tác tự nhiên 1-1.',
                            'don_vi_tinh' => 'THEO_GIO',
                            'don_gia' => 160000,
                            'dang_hoat_dong' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    ]);
                }
            }
        }

        // 3. Them Caregiver 2 (Thầy Lê Hoàng Nam)
        $cg2Auth = DB::table('auth.users')->where('email', 'nam.le@demo.mamnho.vn')->first();
        if (!$cg2Auth) {
            $cg2Uid = (string) Str::uuid();
            DB::table('auth.users')->insert([
                'id' => $cg2Uid,
                'instance_id' => '00000000-0000-0000-0000-000000000000',
                'aud' => 'authenticated',
                'role' => 'authenticated',
                'email' => 'nam.le@demo.mamnho.vn',
                'encrypted_password' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $cg2Uid = $cg2Auth->id;
        }

        $cg2User = DB::table('nguoi_dung')->where('email', 'nam.le@demo.mamnho.vn')->first();
        if (!$cg2User) {
            $cg2UserId = DB::table('nguoi_dung')->insertGetId([
                'auth_id' => $cg2Uid,
                'ho_ten' => 'Thầy Lê Hoàng Nam',
                'email' => 'nam.le@demo.mamnho.vn',
                'so_dien_thoai' => '0977 234 567',
                'vai_tro' => 'NGUOI_GIU_TRE',
                'trang_thai' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $cg2ProfileId = DB::table('nguoi_giu_tre')->insertGetId([
                'nguoi_dung_id' => $cg2UserId,
                'tinh_thanh_id' => $tinhThanhId,
                'phuong_xa_id' => $phuongXa1,
                'gioi_thieu' => 'Cử nhân Sư phạm Toán & Anh văn tiểu học, Huấn luyện viên Bơi lội và Giáo dục thể chất trẻ em. Chuyên kèm bé ôn bài và rèn luyện thể chất, tự tin và năng động.',
                'kinh_nghiem_nam' => 4,
                'dia_chi_lam_viec' => 'Quận 1, Quận 7, TP.HCM',
                'trang_thai_kyc' => 'VERIFIED',
                'diem_danh_gia_tb' => 4.88,
                'so_luot_danh_gia' => 24,
                'anh_dai_dien' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&q=80&w=300',
                'ten_ngan_hang' => 'MB Bank',
                'chu_tai_khoan' => 'LE HOANG NAM',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('ky_nang_nguoi_giu_tre')->insert([
                [
                    'nguoi_giu_tre_id' => $cg2ProfileId,
                    'danh_muc_ky_nang_id' => 3, // Toan tu duy
                    'muc_do' => 'NANG_CAO',
                    'kinh_nghiem_nam' => 4,
                    'mo_ta_kinh_nghiem' => 'Toán FingerMath và tư duy Soroban cơ bản cho trẻ mầm non & tiểu học.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'nguoi_giu_tre_id' => $cg2ProfileId,
                    'danh_muc_ky_nang_id' => 5, // Van dong the chat
                    'muc_do' => 'CHUYEN_NGHIEP',
                    'kinh_nghiem_nam' => 4,
                    'mo_ta_kinh_nghiem' => 'Rèn luyện thăng bằng, phối hợp vận động và bơi lội chống đuối nước.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            ]);

            DB::table('bang_gia_dich_vu')->insert([
                'nguoi_giu_tre_id' => $cg2ProfileId,
                'danh_muc_ky_nang_id' => 3,
                'ten_goi_dich_vu' => 'Gia sư Toán tư duy & Thể chất',
                'loai_dich_vu' => 'KET_HOP',
                'mo_ta' => 'Kết hợp 60 phút học tư duy và 60 phút vận động ngoài trời giúp bé giải phóng năng lượng tích cực.',
                'don_vi_tinh' => 'THEO_GIO',
                'don_gia' => 150000,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4. Them Caregiver 3 (Chị Trần Thị Mai)
        $cg3Auth = DB::table('auth.users')->where('email', 'mai.tran@demo.mamnho.vn')->first();
        if (!$cg3Auth) {
            $cg3Uid = (string) Str::uuid();
            DB::table('auth.users')->insert([
                'id' => $cg3Uid,
                'instance_id' => '00000000-0000-0000-0000-000000000000',
                'aud' => 'authenticated',
                'role' => 'authenticated',
                'email' => 'mai.tran@demo.mamnho.vn',
                'encrypted_password' => '',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $cg3Uid = $cg3Auth->id;
        }

        $cg3User = DB::table('nguoi_dung')->where('email', 'mai.tran@demo.mamnho.vn')->first();
        if (!$cg3User) {
            $cg3UserId = DB::table('nguoi_dung')->insertGetId([
                'auth_id' => $cg3Uid,
                'ho_ten' => 'Chị Trần Thị Mai',
                'email' => 'mai.tran@demo.mamnho.vn',
                'so_dien_thoai' => '0912 888 999',
                'vai_tro' => 'NGUOI_GIU_TRE',
                'trang_thai' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $cg3ProfileId = DB::table('nguoi_giu_tre')->insertGetId([
                'nguoi_dung_id' => $cg3UserId,
                'tinh_thanh_id' => $tinhThanhId,
                'phuong_xa_id' => $phuongXa2,
                'gioi_thieu' => 'Chuyên gia bảo mẫu gia đình & dinh dưỡng ăn dặm cho bé từ 6 tháng - 5 tuổi. Hơn 7 năm kinh nghiệm làm việc cho gia đình chuyên gia nước ngoài, tận tâm, trung thực và chu đáo.',
                'kinh_nghiem_nam' => 7,
                'dia_chi_lam_viec' => 'Quận 2, Quận 1, Quận 3, TP.HCM',
                'trang_thai_kyc' => 'VERIFIED',
                'diem_danh_gia_tb' => 5.00,
                'so_luot_danh_gia' => 52,
                'anh_dai_dien' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=300',
                'ten_ngan_hang' => 'Techcombank',
                'chu_tai_khoan' => 'TRAN THI MAI',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('ky_nang_nguoi_giu_tre')->insert([
                [
                    'nguoi_giu_tre_id' => $cg3ProfileId,
                    'danh_muc_ky_nang_id' => 2, // Cham soc an toan
                    'muc_do' => 'CHUYEN_NGHIEP',
                    'kinh_nghiem_nam' => 7,
                    'mo_ta_kinh_nghiem' => 'Thực đơn ăn dặm BLW và chế độ dinh dưỡng chuyên biệt cho trẻ.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            ]);

            DB::table('bang_gia_dich_vu')->insert([
                'nguoi_giu_tre_id' => $cg3ProfileId,
                'danh_muc_ky_nang_id' => 2,
                'ten_goi_dich_vu' => 'Chăm sóc dinh dưỡng & Bảo mẫu toàn diện',
                'loai_dich_vu' => 'CHAM_SOC',
                'mo_ta' => 'Chuẩn bị bữa ăn theo tháp dinh dưỡng, cho bé uống sữa, rèn nếp ngủ ngoan và chăm sóc an toàn.',
                'don_vi_tinh' => 'THEO_GIO',
                'don_gia' => 140000,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 5. Cap nhat Parent (Chị Nguyễn Thị Lan)
        $parentUser = DB::table('nguoi_dung')->where('email', 'phonght.20905@gmail.com')->first();
        if ($parentUser) {
            DB::table('nguoi_dung')->where('id', $parentUser->id)->update([
                'ho_ten' => 'Chị Nguyễn Thị Lan',
                'so_dien_thoai' => '0901 234 567',
                'vai_tro' => 'PHU_HUYNH',
                'trang_thai' => 'ACTIVE',
                'updated_at' => now(),
            ]);

            DB::table('phu_huynh')->where('nguoi_dung_id', $parentUser->id)->update([
                'tinh_thanh_id' => $tinhThanhId,
                'phuong_xa_id' => $phuongXa2,
                'dia_chi_chi_tiet' => '123 Nguyễn Thị Minh Khai, Phường 6, Quận 3, TP.HCM',
                'anh_dai_dien' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=300',
                'updated_at' => now(),
            ]);

            $parentProfile = DB::table('phu_huynh')->where('nguoi_dung_id', $parentUser->id)->first();
            if ($parentProfile) {
                // 6. Them Ho so con cai (tre_nho)
                $child1 = DB::table('tre_nho')->where('phu_huynh_id', $parentProfile->id)->where('ho_ten', 'Bé Minh Anh')->first();
                if (!$child1) {
                    $child1Id = DB::table('tre_nho')->insertGetId([
                        'phu_huynh_id' => $parentProfile->id,
                        'ho_ten' => 'Bé Minh Anh',
                        'ngay_sinh' => '2021-04-12',
                        'gioi_tinh' => 'NAM',
                        'di_ung' => 'Đậu phộng, Phấn hoa',
                        'tinh_cach' => 'Bé hiếu động, thích xe ô tô và khủng long. Đôi khi bướng bỉnh khi buồn ngủ.',
                        'luu_y_dac_biet' => 'Hen suyễn nhẹ khi trời lạnh — có bình xịt Ventolin để trên tủ bếp. Không cho xem iPad quá 30 phút/ngày. Kèm 45 phút phát âm tiếng Anh buổi sáng.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $child1Id = $child1->id;
                }

                $child2 = DB::table('tre_nho')->where('phu_huynh_id', $parentProfile->id)->where('ho_ten', 'Bé Thảo My')->first();
                if (!$child2) {
                    DB::table('tre_nho')->insert([
                        'phu_huynh_id' => $parentProfile->id,
                        'ho_ten' => 'Bé Thảo My',
                        'ngay_sinh' => '2023-08-20',
                        'gioi_tinh' => 'NU',
                        'di_ung' => 'Hải sản có vỏ (tôm, cua)',
                        'tinh_cach' => 'Bé ngoan, hơi nhút nhát với người lạ lúc đầu, thích nghe kể chuyện tranh và nghe nhạc.',
                        'luu_y_dac_biet' => 'Uống sữa 180ml sau bữa trưa lúc 12:00. Giờ ngủ trưa: 12:30 - 14:00.',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // 7. Them Don dat lich mau (don_dat_lich)
                $caregiver = DB::table('nguoi_giu_tre')->first();
                if ($caregiver && $child1Id) {
                    $bookingExists = DB::table('don_dat_lich')->where('phu_huynh_id', $parentProfile->id)->exists();
                    if (!$bookingExists) {
                        $startTime = now()->setTime(8, 0, 0);
                        $endTime = now()->setTime(17, 0, 0);

                        $bookingId = DB::table('don_dat_lich')->insertGetId([
                            'phu_huynh_id' => $parentProfile->id,
                            'nguoi_giu_tre_id' => $caregiver->id,
                            'tre_nho_id' => $child1Id,
                            'bang_gia_dich_vu_id' => null,
                            'trang_thai' => 'IN_PROGRESS',
                            'thoi_gian_bat_dau' => $startTime,
                            'thoi_gian_ket_thuc' => $endTime,
                            'ghi_chu_yeu_cau' => 'Mẹ làm ca sáng từ 7:30 - 17:00. Ông nội ở tầng dưới, có thể liên hệ nếu khẩn cấp.',
                            'ten_goi_dich_vu_snapshot' => 'Chăm sóc & Giáo dục sớm theo giờ',
                            'loai_dich_vu_snapshot' => 'CHAM_SOC',
                            'don_vi_tinh_snapshot' => 'THEO_GIO',
                            'don_gia_snapshot' => 120000,
                            'so_luong_tinh_tien' => 9,
                            'tong_tien' => 1080000,
                            'ty_le_coc' => 25,
                            'tien_coc' => 270000,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // 8. Them Nhat ky ca lam (nhat_ky_ca_lam)
                        DB::table('nhat_ky_ca_lam')->insert([
                            [
                                'don_dat_lich_id' => $bookingId,
                                'nguoi_dung_id' => $cg1User->id,
                                'loai_nhat_ky' => 'BAT_DAU_CA',
                                'noi_dung' => 'Cô Hà đã có mặt đúng 08:00. Đã đo thân nhiệt cho bé Minh Anh đạt 36.8°C, bé vui vẻ và hợp tác.',
                                'thoi_diem' => now()->setTime(8, 5, 0),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ],
                            [
                                'don_dat_lich_id' => $bookingId,
                                'nguoi_dung_id' => $cg1User->id,
                                'loai_nhat_ky' => 'HOC_TAP',
                                'noi_dung' => 'Cùng bé tập đọc từ vựng tiếng Anh chủ đề động vật và tô màu tranh khủng long trong 45 phút.',
                                'thoi_diem' => now()->setTime(10, 30, 0),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ],
                            [
                                'don_dat_lich_id' => $bookingId,
                                'nguoi_dung_id' => $cg1User->id,
                                'loai_nhat_ky' => 'AN_UONG',
                                'noi_dung' => 'Bé ăn hết một bát cơm thịt kho và canh súp bí đỏ. Uống 180ml nước ấm. Không có dấu hiệu dị ứng.',
                                'thoi_diem' => now()->setTime(12, 0, 0),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ],
                        ]);
                    }
                }
            }
        }
    }
}
