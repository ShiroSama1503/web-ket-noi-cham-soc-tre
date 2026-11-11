<?php

namespace Tests\Feature\NguoiGiuTre;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

/** 04 §2.9 — kỹ năng (03 §3.3) và bảng giá (03 §6) của người giữ trẻ. */
class KyNangBangGiaTest extends TestCase
{
    use RefreshDatabase, TaoDuLieuMau;

    public function test_them_sua_xoa_ky_nang(): void
    {
        $danhMuc = $this->danhMuc('Bơi lội');
        $this->dangNhap($this->nguoiGiuTre());

        $id = $this->postJson('/api/caregiver/skills', ['danh_muc_ky_nang_id' => $danhMuc->id, 'muc_do' => 'TRUNG_CAP', 'kinh_nghiem_nam' => 3])
            ->assertCreated()
            ->assertJsonPath('message', 'Đã thêm kỹ năng vào hồ sơ.')
            ->assertJsonPath('data.ten', 'Bơi lội')
            ->json('data.id');

        $this->postJson('/api/caregiver/skills', ['danh_muc_ky_nang_id' => $danhMuc->id, 'muc_do' => 'CO_BAN', 'kinh_nghiem_nam' => 1])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Bạn đã thêm kỹ năng này vào hồ sơ.');

        $this->putJson("/api/caregiver/skills/{$id}", ['muc_do' => 'NANG_CAO', 'kinh_nghiem_nam' => 4, 'mo_ta_kinh_nghiem' => 'HLV CLB'])
            ->assertOk()
            ->assertJsonPath('data.muc_do', 'NANG_CAO')
            ->assertJsonPath('data.mo_ta_kinh_nghiem', 'HLV CLB');

        $this->deleteJson("/api/caregiver/skills/{$id}")->assertOk();
        $this->getJson('/api/caregiver/profile')->assertJsonCount(0, 'data.skills');
    }

    public function test_them_ky_nang_khong_hoat_dong_thi_422(): void
    {
        $this->dangNhap($this->nguoiGiuTre());

        $this->postJson('/api/caregiver/skills', ['danh_muc_ky_nang_id' => $this->danhMuc('Tắt', false)->id, 'muc_do' => 'CO_BAN', 'kinh_nghiem_nam' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('errors.danh_muc_ky_nang_id.0', 'Kỹ năng này hiện không hoạt động.');

        $this->postJson('/api/caregiver/skills', ['danh_muc_ky_nang_id' => 1, 'muc_do' => 'X', 'kinh_nghiem_nam' => 81])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['muc_do', 'kinh_nghiem_nam']);
    }

    public function test_xoa_ky_nang_dang_duoc_dung_thi_409(): void
    {
        $gtNguoiDung = $this->nguoiGiuTre();
        $gt = $gtNguoiDung->nguoiGiuTre;
        $danhMuc = $this->danhMuc();
        $kyNang = $gt->kyNang()->create(['danh_muc_ky_nang_id' => $danhMuc->id, 'muc_do' => 'CO_BAN']);
        $goi = $this->goiGia($gt, ['danh_muc_ky_nang_id' => $danhMuc->id]);
        $this->dangNhap($gtNguoiDung);

        $this->deleteJson("/api/caregiver/skills/{$kyNang->id}")->assertStatus(409)->assertJsonPath('code', 'KY_NANG_DANG_DUOC_DUNG');

        // Gói đã ngừng thì không chặn; giấy tờ KYC gắn kỹ năng thì chặn.
        $goi->forceFill(['dang_hoat_dong' => false])->save();
        $g = $gt->bangCap()->make(['loai_giay_to' => 'CHUNG_CHI', 'ten_giay_to' => 'cc.pdf', 'duong_dan_storage' => 'kyc/cc.pdf', 'ky_nang_nguoi_giu_tre_id' => $kyNang->id]);
        $g->trang_thai_duyet = 'PENDING';
        $g->save();
        $this->deleteJson("/api/caregiver/skills/{$kyNang->id}")->assertStatus(409);

        $g->delete();
        $this->deleteJson("/api/caregiver/skills/{$kyNang->id}")->assertOk();
    }

    public function test_ky_nang_va_goi_cua_nguoi_khac_tra_404(): void
    {
        $khac = $this->nguoiGiuTre()->nguoiGiuTre;
        $kyNang = $khac->kyNang()->create(['danh_muc_ky_nang_id' => $this->danhMuc()->id, 'muc_do' => 'CO_BAN']);
        $goi = $this->goiGia($khac);
        $this->dangNhap($this->nguoiGiuTre());

        $this->putJson("/api/caregiver/skills/{$kyNang->id}", ['muc_do' => 'NANG_CAO', 'kinh_nghiem_nam' => 1])->assertNotFound();
        $this->deleteJson("/api/caregiver/skills/{$kyNang->id}")->assertNotFound();
        $this->putJson("/api/caregiver/services/{$goi->id}", [
            'ten_goi_dich_vu' => 'x', 'loai_dich_vu' => 'CHAM_SOC', 'don_vi_tinh' => 'THEO_GIO', 'don_gia' => 1, 'dang_hoat_dong' => false,
        ])->assertNotFound();
        $this->assertTrue($goi->fresh()->dang_hoat_dong);
    }

    public function test_bang_gia_tao_sua_bat_tat_va_sap_xep(): void
    {
        $this->dangNhap($this->nguoiGiuTre());
        $duLieu = ['ten_goi_dich_vu' => 'Trông trẻ theo giờ', 'loai_dich_vu' => 'CHAM_SOC', 'don_vi_tinh' => 'THEO_GIO', 'don_gia' => 120000];

        $id = $this->postJson('/api/caregiver/services', $duLieu)
            ->assertCreated()
            ->assertJsonPath('data.dang_hoat_dong', true)
            ->assertJsonPath('data.don_gia', 120000)
            ->json('data.id');
        $this->postJson('/api/caregiver/services', ['ten_goi_dich_vu' => 'Ăn trưa cùng bé'] + $duLieu)->assertCreated();

        $this->putJson("/api/caregiver/services/{$id}", $duLieu)->assertUnprocessable()->assertJsonValidationErrors('dang_hoat_dong');
        $this->putJson("/api/caregiver/services/{$id}", ['don_gia' => 150000, 'dang_hoat_dong' => false] + $duLieu)
            ->assertOk()
            ->assertJsonPath('data.don_gia', 150000)
            ->assertJsonPath('data.dang_hoat_dong', false);

        $this->getJson('/api/caregiver/services')
            ->assertOk()
            ->assertJsonPath('data.0.ten_goi_dich_vu', 'Ăn trưa cùng bé')
            ->assertJsonPath('data.1.dang_hoat_dong', false);
    }

    public function test_bang_gia_validation_va_ky_nang_phai_co_trong_ho_so(): void
    {
        $gtNguoiDung = $this->nguoiGiuTre();
        $this->dangNhap($gtNguoiDung);
        $duLieu = ['ten_goi_dich_vu' => 'Kèm Toán', 'loai_dich_vu' => 'GIA_SU', 'don_vi_tinh' => 'THEO_BUOI', 'don_gia' => 200000];
        $danhMuc = $this->danhMuc('Kèm Toán');

        $this->postJson('/api/caregiver/services', ['danh_muc_ky_nang_id' => $danhMuc->id] + $duLieu)
            ->assertUnprocessable()
            ->assertJsonPath('errors.danh_muc_ky_nang_id.0', 'Kỹ năng này chưa có trong hồ sơ của bạn. Vui lòng thêm kỹ năng trước.');

        $gtNguoiDung->nguoiGiuTre->kyNang()->create(['danh_muc_ky_nang_id' => $danhMuc->id, 'muc_do' => 'NANG_CAO']);
        $this->postJson('/api/caregiver/services', ['danh_muc_ky_nang_id' => $danhMuc->id] + $duLieu)
            ->assertCreated()
            ->assertJsonPath('data.ten_ky_nang', 'Kèm Toán');

        $this->postJson('/api/caregiver/services', ['don_gia' => 0, 'loai_dich_vu' => 'X', 'ten_goi_dich_vu' => str_repeat('a', 181)] + $duLieu)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['don_gia', 'loai_dich_vu', 'ten_goi_dich_vu']);
    }

    public function test_phu_huynh_khong_goi_duoc_api_nguoi_giu_tre(): void
    {
        $this->dangNhap($this->phuHuynh());

        $this->getJson('/api/caregiver/services')->assertForbidden();
        $this->postJson('/api/caregiver/skills', [])->assertForbidden();
    }
}
