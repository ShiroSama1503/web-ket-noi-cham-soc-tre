<?php

namespace Database\Seeders;

use App\Enums\DonViTinh;
use App\Enums\LoaiDichVu;
use App\Enums\LoaiGiayTo;
use App\Enums\MucDoKyNang;
use App\Enums\TrangThaiDuyet;
use App\Enums\TrangThaiKyc;
use App\Enums\VaiTro;
use App\Models\DanhMucKyNang;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\PhuongXa;
use App\Models\TinhThanh;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Tài khoản demo (02 §7). Mật khẩu chung "Demo@123456", email đã xác nhận.
 * - 2 phụ huynh, mỗi người 1–2 bé (parent1 có bé dị ứng đậu phộng).
 * - 4 người giữ trẻ: caregiver1, caregiver2 VERIFIED (có kỹ năng, bảng giá);
 *   caregiver3 PENDING; caregiver4 NOT_SUBMITTED.
 * Thời gian làm việc: WorkScheduleSeeder.
 */
class DemoAccountSeeder extends Seeder
{
    public const MAT_KHAU = 'Demo@123456';

    public function run(): void
    {
        $haNoi = TinhThanh::where('ma_dinh_danh', '01')->firstOrFail();
        $phuong = fn (string $ten) => PhuongXa::where('tinh_thanh_id', $haNoi->id)->where('ten', 'Phường '.$ten)->firstOrFail();
        $kyNang = fn (string $ten) => DanhMucKyNang::where('ten', $ten)->firstOrFail();
        $admin = User::where('email', 'superadmin@carenest.local')->first();

        // ---- Phụ huynh -----------------------------------------------------
        $ph1 = $this->taoNguoiDung('parent1@demo.local', 'Nguyễn Thị An', VaiTro::PHU_HUYNH, '0912345601');
        $hoSo1 = $ph1->phuHuynh()->create([
            'tinh_thanh_id' => $haNoi->id,
            'phuong_xa_id' => $phuong('Cầu Giấy')->id,
            'dia_chi_chi_tiet' => '12 Trần Thái Tông, Cầu Giấy, Hà Nội',
        ]);
        $hoSo1->treNho()->createMany([
            [
                'ho_ten' => 'Trần Minh Khang', 'ngay_sinh' => now()->subYears(5)->subMonths(3)->toDateString(),
                'gioi_tinh' => 'NAM', 'nhom_mau' => 'O', 'di_ung' => 'Đậu phộng, tôm',
                'tinh_cach' => 'Hiếu động, thích xếp hình', 'so_thich' => 'Lego, vẽ',
                'luu_y_dac_biet' => 'Dị ứng đậu phộng nặng — tuyệt đối không cho ăn đồ có đậu phộng. Có thuốc chống dị ứng trong tủ lạnh.',
            ],
            [
                'ho_ten' => 'Trần Gia Hân', 'ngay_sinh' => now()->subMonths(8)->toDateString(),
                'gioi_tinh' => 'NU', 'nhom_mau' => 'CHUA_RO', 'tinh_cach' => 'Ngoan, dễ ngủ',
            ],
        ]);

        $ph2 = $this->taoNguoiDung('parent2@demo.local', 'Lê Văn Bình', VaiTro::PHU_HUYNH, '0912345602');
        $hoSo2 = $ph2->phuHuynh()->create([
            'tinh_thanh_id' => $haNoi->id,
            'phuong_xa_id' => $phuong('Đống Đa')->id,
            'dia_chi_chi_tiet' => '45 Tây Sơn, Đống Đa, Hà Nội',
        ]);
        $hoSo2->treNho()->create([
            'ho_ten' => 'Lê Bảo Ngọc', 'ngay_sinh' => now()->subYears(8)->toDateString(),
            'gioi_tinh' => 'NU', 'nhom_mau' => 'A', 'so_thich' => 'Đọc truyện, piano',
            'luu_y_dac_biet' => 'Cận thị nhẹ, đeo kính khi học.',
        ]);

        // ---- Người giữ trẻ -------------------------------------------------
        // 1. Bảo mẫu — VERIFIED
        $gt1 = $this->taoNguoiGiuTre('caregiver1@demo.local', 'Phạm Thu Hà', '0912345611', [
            'tinh_thanh_id' => $haNoi->id, 'phuong_xa_id' => $phuong('Cầu Giấy')->id,
            'gioi_thieu' => 'Bảo mẫu 6 năm kinh nghiệm chăm trẻ sơ sinh và mầm non. Có chứng chỉ sơ cấp cứu nhi khoa.',
            'kinh_nghiem_nam' => 6, 'dia_chi_lam_viec' => 'Cầu Giấy, Ba Đình, Tây Hồ',
            'trang_thai_kyc' => TrangThaiKyc::VERIFIED, 'diem_danh_gia_tb' => 4.9, 'so_luot_danh_gia' => 42,
        ]);
        $kn1 = $gt1->kyNang()->create(['danh_muc_ky_nang_id' => $kyNang('Chăm trẻ sơ sinh')->id, 'muc_do' => MucDoKyNang::CHUYEN_NGHIEP, 'kinh_nghiem_nam' => 6, 'mo_ta_kinh_nghiem' => 'Chăm nhiều bé từ 1 tháng tuổi.']);
        $gt1->kyNang()->create(['danh_muc_ky_nang_id' => $kyNang('Chăm sóc cơ bản')->id, 'muc_do' => MucDoKyNang::NANG_CAO, 'kinh_nghiem_nam' => 6]);
        $knSoCuu = $gt1->kyNang()->create(['danh_muc_ky_nang_id' => $kyNang('Sơ cấp cứu nhi khoa')->id, 'muc_do' => MucDoKyNang::TRUNG_CAP, 'kinh_nghiem_nam' => 3]);
        $gt1->bangGia()->createMany([
            ['ten_goi_dich_vu' => 'Trông trẻ theo giờ', 'loai_dich_vu' => LoaiDichVu::CHAM_SOC, 'don_vi_tinh' => DonViTinh::THEO_GIO, 'don_gia' => 120000, 'danh_muc_ky_nang_id' => $kyNang('Chăm sóc cơ bản')->id],
            ['ten_goi_dich_vu' => 'Chăm bé sơ sinh cả ngày', 'loai_dich_vu' => LoaiDichVu::CHAM_SOC, 'don_vi_tinh' => DonViTinh::THEO_NGAY, 'don_gia' => 850000, 'danh_muc_ky_nang_id' => $kn1->danh_muc_ky_nang_id],
        ]);
        $this->taoGiayToKyc($gt1, TrangThaiDuyet::APPROVED, $admin, [[LoaiGiayTo::CHUNG_CHI, $knSoCuu->id]]);

        // 2. Gia sư — VERIFIED
        $gt2 = $this->taoNguoiGiuTre('caregiver2@demo.local', 'Đỗ Quang Minh', '0912345612', [
            'tinh_thanh_id' => $haNoi->id, 'phuong_xa_id' => $phuong('Đống Đa')->id,
            'gioi_thieu' => 'Sinh viên năm cuối ĐH Sư phạm, kèm Toán và Tiếng Anh tiểu học.',
            'kinh_nghiem_nam' => 3, 'dia_chi_lam_viec' => 'Đống Đa, Thanh Xuân, Hai Bà Trưng',
            'trang_thai_kyc' => TrangThaiKyc::VERIFIED, 'diem_danh_gia_tb' => 4.7, 'so_luot_danh_gia' => 18,
        ]);
        $gt2->kyNang()->create(['danh_muc_ky_nang_id' => $kyNang('Kèm Toán')->id, 'muc_do' => MucDoKyNang::NANG_CAO, 'kinh_nghiem_nam' => 3]);
        $gt2->kyNang()->create(['danh_muc_ky_nang_id' => $kyNang('Tiếng Anh giao tiếp')->id, 'muc_do' => MucDoKyNang::TRUNG_CAP, 'kinh_nghiem_nam' => 2]);
        $gt2->bangGia()->createMany([
            ['ten_goi_dich_vu' => 'Kèm Toán tiểu học (90 phút)', 'loai_dich_vu' => LoaiDichVu::GIA_SU, 'don_vi_tinh' => DonViTinh::THEO_BUOI, 'don_gia' => 200000, 'danh_muc_ky_nang_id' => $kyNang('Kèm Toán')->id],
            ['ten_goi_dich_vu' => 'Tiếng Anh giao tiếp theo giờ', 'loai_dich_vu' => LoaiDichVu::GIA_SU, 'don_vi_tinh' => DonViTinh::THEO_GIO, 'don_gia' => 150000, 'danh_muc_ky_nang_id' => $kyNang('Tiếng Anh giao tiếp')->id],
        ]);
        $this->taoGiayToKyc($gt2, TrangThaiDuyet::APPROVED, $admin);

        // 3. Đã nộp KYC, đang chờ duyệt
        $gt3 = $this->taoNguoiGiuTre('caregiver3@demo.local', 'Vũ Thị Lan', '0912345613', [
            'tinh_thanh_id' => $haNoi->id, 'phuong_xa_id' => $phuong('Hoàn Kiếm')->id,
            'gioi_thieu' => 'Nhận trông trẻ cuối tuần.', 'kinh_nghiem_nam' => 2,
            'trang_thai_kyc' => TrangThaiKyc::PENDING,
        ]);
        $gt3->kyNang()->create(['danh_muc_ky_nang_id' => $kyNang('Chăm sóc cơ bản')->id, 'muc_do' => MucDoKyNang::CO_BAN, 'kinh_nghiem_nam' => 2]);
        $gt3->bangGia()->create(['ten_goi_dich_vu' => 'Trông trẻ cuối tuần', 'loai_dich_vu' => LoaiDichVu::CHAM_SOC, 'don_vi_tinh' => DonViTinh::THEO_GIO, 'don_gia' => 100000]);
        $this->taoGiayToKyc($gt3, TrangThaiDuyet::PENDING);

        // 4. Mới đăng ký, chưa nộp KYC
        $this->taoNguoiGiuTre('caregiver4@demo.local', 'Hoàng Minh Tuấn', null, [
            'trang_thai_kyc' => TrangThaiKyc::NOT_SUBMITTED,
        ]);
    }

    private function taoNguoiDung(string $email, string $hoTen, VaiTro $vaiTro, ?string $sdt): NguoiDung
    {
        $nguoiDung = new NguoiDung([
            'ho_ten' => $hoTen,
            'email' => $email,
            'mat_khau' => self::MAT_KHAU,
            'vai_tro' => $vaiTro,
            'so_dien_thoai' => $sdt,
        ]);
        $nguoiDung->email_verified_at = now();
        $nguoiDung->save();

        return $nguoiDung;
    }

    private function taoNguoiGiuTre(string $email, string $hoTen, ?string $sdt, array $hoSo): NguoiGiuTre
    {
        $nguoiDung = $this->taoNguoiDung($email, $hoTen, VaiTro::NGUOI_GIU_TRE, $sdt);

        $nguoiGiuTre = new NguoiGiuTre($hoSo);
        // Các cột tổng hợp / do admin quyết định không nằm trong $fillable.
        foreach (['trang_thai_kyc', 'diem_danh_gia_tb', 'so_luot_danh_gia'] as $cot) {
            if (array_key_exists($cot, $hoSo)) {
                $nguoiGiuTre->{$cot} = $hoSo[$cot];
            }
        }
        $nguoiDung->nguoiGiuTre()->save($nguoiGiuTre);

        return $nguoiGiuTre;
    }

    /**
     * CCCD 2 mặt (+ giấy tờ thêm) với ảnh placeholder "MẪU" trên disk private — không dùng giấy tờ thật.
     *
     * @param  list<array{0: LoaiGiayTo, 1: ?int}>  $them
     */
    private function taoGiayToKyc(NguoiGiuTre $gt, TrangThaiDuyet $trangThai, ?User $admin = null, array $them = []): void
    {
        $giayTo = [[LoaiGiayTo::CCCD_MAT_TRUOC, null], [LoaiGiayTo::CCCD_MAT_SAU, null], ...$them];

        foreach ($giayTo as [$loai, $kyNangId]) {
            $duongDan = "kyc/{$gt->id}/".strtolower($loai->value).'.png';
            Storage::disk('private')->put($duongDan, $this->anhMau($loai->label()));

            $banGhi = $gt->bangCap()->make([
                'loai_giay_to' => $loai,
                'ten_giay_to' => strtolower($loai->value).'.png',
                'duong_dan_storage' => $duongDan,
                'ky_nang_nguoi_giu_tre_id' => $kyNangId,
            ]);
            $banGhi->trang_thai_duyet = $trangThai;
            if ($trangThai === TrangThaiDuyet::APPROVED) {
                $banGhi->admin_duyet_id = $admin?->id;
                $banGhi->thoi_diem_duyet = now();
            }
            $banGhi->save();
        }
    }

    /** Ảnh PNG xám có chữ "MAU" (GD); không có GD thì dùng PNG 1×1. */
    private function anhMau(string $nhan): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        }

        $anh = imagecreatetruecolor(640, 400);
        imagefill($anh, 0, 0, imagecolorallocate($anh, 210, 210, 210));
        $mau = imagecolorallocate($anh, 90, 90, 90);
        imagestring($anh, 5, 250, 170, 'MAU - DU LIEU GIA', $mau);
        // Str::ascii bỏ dấu tiếng Việt giống nhau trên mọi HĐH (iconv TRANSLIT trên Windows ném lỗi "illegal character").
        imagestring($anh, 4, 250, 200, Str::ascii($nhan) ?: 'KYC', $mau);

        ob_start();
        imagepng($anh);
        imagedestroy($anh);

        return (string) ob_get_clean();
    }
}
