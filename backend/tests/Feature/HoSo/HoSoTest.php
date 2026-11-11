<?php

namespace Tests\Feature\HoSo;

use App\Models\PhuongXa;
use App\Models\TinhThanh;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 04 §2.3 — hồ sơ tài khoản (03 §3.1–3.2). */
class HoSoTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    private TinhThanh $haNoi;

    private TinhThanh $daNang;

    private PhuongXa $cauGiay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->haNoi = TinhThanh::create(['ten' => 'Hà Nội']);
        $this->daNang = TinhThanh::create(['ten' => 'Đà Nẵng']);
        $this->cauGiay = PhuongXa::create(['tinh_thanh_id' => $this->haNoi->id, 'ten' => 'Phường Cầu Giấy']);
    }

    public function test_phu_huynh_xem_va_sua_ho_so(): void
    {
        $ph = $this->phuHuynh();

        $this->dangNhap($ph)->patchJson('/api/auth/profile', [
            'ho_ten' => '  Nguyễn Thị An ',
            'so_dien_thoai' => '0912 345.678',
            'dia_chi_chi_tiet' => '12 Trần Thái Tông',
            'tinh_thanh_id' => $this->haNoi->id,
            'phuong_xa_id' => $this->cauGiay->id,
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cập nhật hồ sơ thành công.')
            ->assertJsonPath('data.user.ho_ten', 'Nguyễn Thị An')
            ->assertJsonPath('data.user.so_dien_thoai', '0912345678')
            ->assertJsonPath('data.profile.ten_tinh_thanh', 'Hà Nội')
            ->assertJsonPath('data.profile.ten_phuong_xa', 'Phường Cầu Giấy')
            ->assertJsonPath('data.profile.dia_chi_chi_tiet', '12 Trần Thái Tông')
            ->assertJsonMissingPath('data.skills');

        // PATCH chỉ đổi trường được gửi.
        $this->patchJson('/api/auth/profile', ['dia_chi_chi_tiet' => '45 Tây Sơn'])
            ->assertOk()
            ->assertJsonPath('data.user.so_dien_thoai', '0912345678')
            ->assertJsonPath('data.profile.phuong_xa_id', $this->cauGiay->id);
    }

    public function test_nguoi_giu_tre_ho_so_co_so_lieu_va_ky_nang_dang_hoat_dong(): void
    {
        $gt = $this->nguoiGiuTre();
        $hoSo = $gt->nguoiGiuTre;
        $hoSo->kyNang()->create(['danh_muc_ky_nang_id' => $this->danhMuc('Bơi lội')->id, 'muc_do' => 'CO_BAN']);
        $hoSo->kyNang()->create(['danh_muc_ky_nang_id' => $this->danhMuc('Đã tắt', false)->id, 'muc_do' => 'CO_BAN']);
        $this->goiGia($hoSo, ['don_gia' => 150000]);
        $this->goiGia($hoSo, ['don_gia' => 90000, 'dang_hoat_dong' => false]);
        $this->goiGia($hoSo, ['don_gia' => 120000]);

        $ph = $this->phuHuynh();
        $tre = $ph->phuHuynh->treNho()->create(['ho_ten' => 'Bé A']);
        $this->donDatLich($tre, $hoSo, 'COMPLETED');

        $this->dangNhap($gt)->patchJson('/api/auth/profile', ['gioi_thieu' => 'Bảo mẫu 6 năm', 'kinh_nghiem_nam' => 6])->assertOk();

        $this->getJson('/api/caregiver/profile')
            ->assertOk()
            ->assertJsonPath('data.profile.gioi_thieu', 'Bảo mẫu 6 năm')
            ->assertJsonPath('data.profile.kinh_nghiem_nam', 6)
            ->assertJsonPath('data.profile.trang_thai_kyc', 'NOT_SUBMITTED')
            ->assertJsonPath('data.profile.so_ca_hoan_thanh', 1)
            ->assertJsonPath('data.profile.gia_thap_nhat', 120000)
            ->assertJsonCount(1, 'data.skills')
            ->assertJsonPath('data.skills.0.ten', 'Bơi lội');
    }

    public function test_quy_tac_tinh_va_phuong(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->patchJson('/api/auth/profile', ['phuong_xa_id' => $this->cauGiay->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.phuong_xa_id.0', 'Vui lòng chọn tỉnh/thành trước khi chọn phường/xã.');

        $this->patchJson('/api/auth/profile', ['tinh_thanh_id' => $this->daNang->id, 'phuong_xa_id' => $this->cauGiay->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.phuong_xa_id.0', 'Phường/xã không thuộc tỉnh/thành đã chọn.');

        $this->patchJson('/api/auth/profile', ['tinh_thanh_id' => $this->haNoi->id, 'phuong_xa_id' => $this->cauGiay->id])->assertOk();

        // Đổi tỉnh mà không gửi phường → phường cũ bị bỏ.
        $this->patchJson('/api/auth/profile', ['tinh_thanh_id' => $this->daNang->id])
            ->assertOk()
            ->assertJsonPath('data.profile.tinh_thanh_id', $this->daNang->id)
            ->assertJsonPath('data.profile.phuong_xa_id', null);
    }

    public function test_so_dien_thoai_sai_hoac_trung_khi_cap_nhat_thi_422(): void
    {
        $this->phuHuynh()->forceFill(['so_dien_thoai' => '0912345678'])->save();
        $this->dangNhap($this->phuHuynh());

        $this->patchJson('/api/auth/profile', ['so_dien_thoai' => '12ab'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.so_dien_thoai.0', 'Số điện thoại không hợp lệ.');

        $this->patchJson('/api/auth/profile', ['so_dien_thoai' => '0912.345.678'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.so_dien_thoai.0', 'Số điện thoại đã được tài khoản khác sử dụng.');
    }

    public function test_kinh_nghiem_va_do_dai(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->patchJson('/api/auth/profile', ['kinh_nghiem_nam' => 81, 'gioi_thieu' => str_repeat('a', 5001), 'ho_ten' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kinh_nghiem_nam', 'gioi_thieu', 'ho_ten']);
    }

    public function test_doi_anh_dai_dien_xoa_anh_cu(): void
    {
        Storage::fake('public');
        $ph = $this->phuHuynh();
        $this->dangNhap($ph);

        $url1 = $this->post('/api/auth/avatar', ['avatar' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])
            ->assertOk()->json('data.anh_dai_dien_url');
        $cu = $ph->phuHuynh->fresh()->anh_dai_dien;
        Storage::disk('public')->assertExists($cu);

        $this->post('/api/auth/avatar', ['avatar' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertMissing($cu);
        $this->assertStringContainsString("/storage/avatars/{$ph->id}/", $url1);
        $this->getJson('/api/auth/me')->assertJsonPath('data.user.anh_dai_dien_url', fn ($u) => str_contains($u, '/storage/avatars/'));
    }

    public function test_anh_dai_dien_sai_dinh_dang_hoac_qua_lon(): void
    {
        Storage::fake('public');
        $this->dangNhap($this->phuHuynh());

        $this->post('/api/auth/avatar', ['avatar' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->post('/api/auth/avatar', ['avatar' => UploadedFile::fake()->image('a.png')->size(3000)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonPath('errors.avatar.0', 'Ảnh đại diện không được lớn hơn 2 MB.');
    }
}
