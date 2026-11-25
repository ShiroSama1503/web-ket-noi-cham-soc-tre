<?php

namespace Tests\Feature;

use App\Models\DanhMucKyNang;
use App\Models\PhuongXa;
use App\Models\TinhThanh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 04 §2.1 — hệ thống & danh mục công khai. */
class HeThongTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_bao_ket_noi_db(): void
    {
        $this->getJson('/api/health')->assertOk()->assertExactJson(['status' => 'ok', 'database' => 'connected']);
    }

    public function test_danh_muc_ky_nang_chi_dang_hoat_dong_va_sap_theo_nhom_roi_ten(): void
    {
        DanhMucKyNang::create(['ten' => 'Vẽ tranh', 'nhom_ky_nang' => 'NANG_KHIEU']);
        DanhMucKyNang::create(['ten' => 'Bơi lội', 'nhom_ky_nang' => 'THE_THAO', 'dang_hoat_dong' => false]);
        DanhMucKyNang::create(['ten' => 'Kèm Toán', 'nhom_ky_nang' => 'HOC_VAN']);
        DanhMucKyNang::create(['ten' => 'Chăm sóc cơ bản', 'nhom_ky_nang' => 'CHAM_SOC', 'bieu_tuong' => 'baby']);

        $this->getJson('/api/skills/categories')
            ->assertOk()
            ->assertJsonPath('count', 3)
            ->assertJsonPath('data.0.ten', 'Chăm sóc cơ bản')
            ->assertJsonPath('data.0.ma_slug', 'cham-soc-co-ban')
            ->assertJsonPath('data.0.bieu_tuong', 'baby')
            ->assertJsonPath('data.1.nhom_ky_nang', 'HOC_VAN')
            ->assertJsonPath('data.2.ten', 'Vẽ tranh')
            ->assertJsonStructure(['data' => [['id', 'ten', 'ma_slug', 'nhom_ky_nang', 'mo_ta', 'bieu_tuong']]]);
    }

    public function test_tinh_thanh_va_phuong_xa(): void
    {
        $hn = TinhThanh::create(['ten' => 'Hà Nội']);
        TinhThanh::create(['ten' => 'Bắc Ninh', 'dang_hoat_dong' => false]);
        $dn = TinhThanh::create(['ten' => 'Đà Nẵng']);
        PhuongXa::create(['tinh_thanh_id' => $hn->id, 'ten' => 'Phường Cầu Giấy']);
        PhuongXa::create(['tinh_thanh_id' => $hn->id, 'ten' => 'Phường Ba Đình']);
        PhuongXa::create(['tinh_thanh_id' => $hn->id, 'ten' => 'Phường Cũ', 'dang_hoat_dong' => false]);
        PhuongXa::create(['tinh_thanh_id' => $dn->id, 'ten' => 'Phường Hải Châu']);

        $this->getJson('/api/locations/provinces')
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('data', [['id' => $dn->id, 'ten' => 'Đà Nẵng'], ['id' => $hn->id, 'ten' => 'Hà Nội']]);

        $this->getJson('/api/locations/wards?province_id='.$hn->id)
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('data.0.ten', 'Phường Ba Đình');
    }

    public function test_phuong_xa_bat_buoc_tinh_ton_tai(): void
    {
        $this->getJson('/api/locations/wards')
            ->assertUnprocessable()
            ->assertJsonPath('errors.province_id.0', 'Vui lòng chọn tỉnh/thành.');

        $this->getJson('/api/locations/wards?province_id=999')
            ->assertUnprocessable()
            ->assertJsonPath('errors.province_id.0', 'Tỉnh/thành không tồn tại.');
    }

    public function test_route_khong_ton_tai_tra_404_tieng_viet(): void
    {
        $this->getJson('/api/khong-co')->assertNotFound()->assertJsonPath('message', 'Không tìm thấy dữ liệu.');
    }
}
