<?php

namespace Tests\Feature\Kyc;

use App\Enums\LoaiGiayTo;
use App\Enums\TrangThaiDuyet;
use App\Enums\TrangThaiKyc;
use App\Exceptions\LoiNghiepVu;
use App\Models\BangCapXacThuc;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\ThongBao;
use App\Models\User;
use App\Services\KycService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 08 §1 — KycService: duyệt, từ chối, tính lại trạng thái, hủy xác minh (03 §5.3). */
class KycServiceTest extends TestCase
{
    use RefreshDatabase;

    private KycService $kyc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kyc = app(KycService::class);
    }

    private function nguoiGiuTre(TrangThaiKyc $trangThai = TrangThaiKyc::PENDING): NguoiGiuTre
    {
        $gt = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $gt->forceFill(['trang_thai_kyc' => $trangThai])->save();

        return $gt;
    }

    private function giayTo(NguoiGiuTre $gt, LoaiGiayTo $loai, TrangThaiDuyet $trangThai = TrangThaiDuyet::PENDING): BangCapXacThuc
    {
        $g = $gt->bangCap()->make([
            'loai_giay_to' => $loai,
            'ten_giay_to' => strtolower($loai->value).'.png',
            'duong_dan_storage' => "kyc/{$gt->id}/".strtolower($loai->value).'.png',
        ]);
        $g->trang_thai_duyet = $trangThai;
        $g->save();

        return $g;
    }

    private function admin(string $role = 'MODERATOR'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_duyet_het_va_du_hai_mat_cccd_thi_verified_va_co_thong_bao(): void
    {
        $gt = $this->nguoiGiuTre();
        $truoc = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC);
        $sau = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_SAU);
        $admin = $this->admin();

        $this->kyc->duyet($truoc, $admin);
        $this->assertSame(TrangThaiKyc::PENDING, $gt->fresh()->trang_thai_kyc);

        $daDuyet = $this->kyc->duyet($sau, $admin);

        $this->assertSame(TrangThaiKyc::VERIFIED, $gt->fresh()->trang_thai_kyc);
        $this->assertSame($admin->id, $daDuyet->admin_duyet_id);
        $this->assertNotNull($daDuyet->thoi_diem_duyet);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $gt->nguoi_dung_id, 'loai_thong_bao' => 'KYC_DA_DUYET']);
    }

    public function test_thieu_mat_sau_thi_van_pending(): void
    {
        $gt = $this->nguoiGiuTre();
        $this->kyc->duyet($this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC), $this->admin());

        $this->assertSame(TrangThaiKyc::PENDING, $gt->fresh()->trang_thai_kyc);
    }

    public function test_con_chung_chi_chua_duyet_thi_van_pending(): void
    {
        $gt = $this->nguoiGiuTre();
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED);
        $this->giayTo($gt, LoaiGiayTo::CHUNG_CHI);
        $sau = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_SAU);

        $this->kyc->duyet($sau, $this->admin());

        $this->assertSame(TrangThaiKyc::PENDING, $gt->fresh()->trang_thai_kyc);
    }

    public function test_tu_choi_mot_giay_thi_rejected_kem_ly_do_trong_thong_bao(): void
    {
        $gt = $this->nguoiGiuTre();
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED);
        $sau = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_SAU);

        $this->kyc->tuChoi($sau, $this->admin(), '  CCCD mờ, không đọc được  ');

        $this->assertSame(TrangThaiKyc::REJECTED, $gt->fresh()->trang_thai_kyc);
        $this->assertSame('CCCD mờ, không đọc được', $sau->fresh()->ly_do_tu_choi);
        $thongBao = ThongBao::where('nguoi_dung_id', $gt->nguoi_dung_id)->where('loai_thong_bao', 'KYC_BI_TU_CHOI')->firstOrFail();
        $this->assertStringContainsString('CCCD mặt sau: CCCD mờ, không đọc được', $thongBao->noi_dung);
    }

    public function test_tu_choi_bat_buoc_ly_do(): void
    {
        $gt = $this->nguoiGiuTre();
        $g = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC);

        try {
            $this->kyc->tuChoi($g, $this->admin(), '   ');
            $this->fail('Phải báo lỗi khi thiếu lý do.');
        } catch (LoiNghiepVu $e) {
            $this->assertSame(422, $e->status);
            $this->assertArrayHasKey('ly_do_tu_choi', $e->errors);
        }

        $this->assertSame(TrangThaiDuyet::PENDING, $g->fresh()->trang_thai_duyet);
    }

    public function test_xu_ly_giay_khong_con_pending_thi_loi(): void
    {
        $gt = $this->nguoiGiuTre();
        $g = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED);

        $this->expectExceptionObject(LoiNghiepVu::xungDot('Hồ sơ này đã được xử lý trước đó.'));
        $this->kyc->tuChoi($g, $this->admin(), 'Lý do');
    }

    public function test_finance_khong_duoc_duyet(): void
    {
        $gt = $this->nguoiGiuTre();
        $g = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC);

        try {
            $this->kyc->duyet($g, $this->admin('FINANCE'));
            $this->fail('FINANCE không được duyệt KYC.');
        } catch (LoiNghiepVu $e) {
            $this->assertSame(403, $e->status);
        }

        $this->assertSame(TrangThaiDuyet::PENDING, $g->fresh()->trang_thai_duyet);
    }

    public function test_admin_bi_vo_hieu_khong_duoc_duyet(): void
    {
        $gt = $this->nguoiGiuTre();
        $admin = User::factory()->create(['role' => 'ADMIN', 'is_active' => false]);

        $this->expectException(LoiNghiepVu::class);
        $this->kyc->duyet($this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC), $admin);
    }

    public function test_duyet_tat_ca_trong_mot_lan(): void
    {
        $gt = $this->nguoiGiuTre();
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC);
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_SAU);
        $this->giayTo($gt, LoaiGiayTo::CHUNG_CHI);

        $this->kyc->duyetTatCa($gt, $this->admin());

        $this->assertSame(TrangThaiKyc::VERIFIED, $gt->fresh()->trang_thai_kyc);
        $this->assertSame(0, $gt->bangCap()->where('trang_thai_duyet', 'PENDING')->count());
        $this->assertSame(1, ThongBao::where('loai_thong_bao', 'KYC_DA_DUYET')->count());
    }

    public function test_duyet_tat_ca_khi_khong_con_giay_cho_thi_loi(): void
    {
        $gt = $this->nguoiGiuTre();
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED);

        $this->expectException(LoiNghiepVu::class);
        $this->kyc->duyetTatCa($gt, $this->admin());
    }

    public function test_huy_xac_minh_chi_super_admin_va_admin_kem_ly_do(): void
    {
        $gt = $this->nguoiGiuTre(TrangThaiKyc::VERIFIED);
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED);
        $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_SAU, TrangThaiDuyet::APPROVED);

        try {
            $this->kyc->huyXacMinh($gt, $this->admin('MODERATOR'), 'Phát hiện giấy tờ giả');
            $this->fail('MODERATOR không được hủy xác minh.');
        } catch (LoiNghiepVu $e) {
            $this->assertSame(403, $e->status);
        }

        $admin = $this->admin('ADMIN');
        $this->kyc->huyXacMinh($gt, $admin, 'Phát hiện giấy tờ giả');

        $gt->refresh();
        $this->assertSame(TrangThaiKyc::REJECTED, $gt->trang_thai_kyc);
        $this->assertSame('Phát hiện giấy tờ giả', $gt->ly_do_huy_xac_minh);
        $this->assertSame($admin->id, $gt->admin_huy_xac_minh_id);
        $this->assertNotNull($gt->thoi_diem_huy_xac_minh);
        $this->assertSame(0, NguoiGiuTre::congKhai()->count());
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $gt->nguoi_dung_id, 'loai_thong_bao' => 'KYC_BI_TU_CHOI']);
    }

    public function test_huy_xac_minh_khi_chua_verified_thi_loi(): void
    {
        $gt = $this->nguoiGiuTre(TrangThaiKyc::PENDING);

        $this->expectException(LoiNghiepVu::class);
        $this->kyc->huyXacMinh($gt, $this->admin('SUPER_ADMIN'), 'Lý do');
    }

    public function test_url_xem_giay_to_chi_cho_admin_duyet(): void
    {
        $gt = $this->nguoiGiuTre();
        $g = $this->giayTo($gt, LoaiGiayTo::CCCD_MAT_TRUOC);

        $url = $this->kyc->urlXemGiayTo($g, $this->admin('MODERATOR'));
        $this->assertStringContainsString('/api/files/private/kyc/', $url);
        $this->assertStringContainsString('signature=', $url);

        $this->expectException(LoiNghiepVu::class);
        $this->kyc->urlXemGiayTo($g, $this->admin('FINANCE'));
    }
}
