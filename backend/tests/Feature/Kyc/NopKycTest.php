<?php

namespace Tests\Feature\Kyc;

use App\Enums\LoaiGiayTo;
use App\Enums\TrangThaiDuyet;
use App\Enums\TrangThaiKyc;
use App\Models\DanhMucKyNang;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\User;
use App\Services\KycService;
use App\Services\PrivateFileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/** 08 §2 — API KYC người giữ trẻ (04 §2.9, 03 §5.2) và file riêng tư (04 §2.14). */
class NopKycTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
    }

    private function dangNhapNguoiGiuTre(): NguoiDung
    {
        $nguoiDung = NguoiDung::factory()->nguoiGiuTre()->create();
        $this->withToken($nguoiDung->createToken('web')->plainTextToken);

        return $nguoiDung;
    }

    private function cccd(): array
    {
        return [
            'cccd_front' => UploadedFile::fake()->image('mat-truoc.jpg', 800, 500),
            'cccd_back' => UploadedFile::fake()->image('mat-sau.png', 800, 500),
        ];
    }

    public function test_nop_ho_so_lan_dau(): void
    {
        $nguoiDung = $this->dangNhapNguoiGiuTre();
        $gt = $nguoiDung->nguoiGiuTre;
        $kyNang = $gt->kyNang()->create(['danh_muc_ky_nang_id' => DanhMucKyNang::create(['ten' => 'Bơi lội', 'nhom_ky_nang' => 'THE_THAO'])->id]);

        $this->post('/api/caregiver/kyc', [
            ...$this->cccd(),
            'certificates' => [UploadedFile::fake()->create('chung-chi-boi.pdf', 300, 'application/pdf')],
            'certificate_types' => ['CHUNG_CHI'],
            'certificate_skill_ids' => [$kyNang->id],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'PENDING');

        $gt->refresh();
        $this->assertSame(TrangThaiKyc::PENDING, $gt->trang_thai_kyc);
        $this->assertSame(3, $gt->bangCap()->count());

        $chungChi = $gt->bangCap()->where('loai_giay_to', 'CHUNG_CHI')->firstOrFail();
        $this->assertSame($kyNang->id, $chungChi->ky_nang_nguoi_giu_tre_id);
        $this->assertSame('chung-chi-boi.pdf', $chungChi->ten_giay_to);
        $this->assertMatchesRegularExpression("#^kyc/{$gt->id}/[0-9a-f-]{36}\.pdf$#", $chungChi->duong_dan_storage);

        foreach ($gt->bangCap as $g) {
            Storage::disk('private')->assertExists($g->duong_dan_storage);
            $this->assertSame(TrangThaiDuyet::PENDING, $g->trang_thai_duyet);
        }

        $this->getJson('/api/caregiver/kyc')
            ->assertOk()
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonCount(3, 'data.documents')
            ->assertJsonMissingPath('data.documents.0.duong_dan_storage');
    }

    public function test_dang_pending_hoac_verified_khong_nop_lai_duoc(): void
    {
        $nguoiDung = $this->dangNhapNguoiGiuTre();

        foreach ([TrangThaiKyc::PENDING, TrangThaiKyc::VERIFIED] as $trangThai) {
            $nguoiDung->nguoiGiuTre->forceFill(['trang_thai_kyc' => $trangThai])->save();

            $this->post('/api/caregiver/kyc', $this->cccd(), ['Accept' => 'application/json'])
                ->assertStatus(409)
                ->assertJsonPath('message', 'Hồ sơ KYC hiện không thể gửi lại.');
        }
    }

    public function test_nop_lai_sau_rejected_xoa_het_giay_to_cu_ke_ca_da_duyet(): void
    {
        $nguoiDung = $this->dangNhapNguoiGiuTre();
        $gt = $nguoiDung->nguoiGiuTre;
        $gt->forceFill(['trang_thai_kyc' => TrangThaiKyc::REJECTED, 'ly_do_huy_xac_minh' => 'Giấy tờ giả'])->save();

        $cu = [];
        foreach ([[LoaiGiayTo::CCCD_MAT_TRUOC, TrangThaiDuyet::APPROVED], [LoaiGiayTo::CCCD_MAT_SAU, TrangThaiDuyet::REJECTED]] as [$loai, $tt]) {
            $duongDan = "kyc/{$gt->id}/cu-".strtolower($loai->value).'.png';
            Storage::disk('private')->put($duongDan, 'x');
            $g = $gt->bangCap()->make(['loai_giay_to' => $loai, 'ten_giay_to' => 'cu.png', 'duong_dan_storage' => $duongDan]);
            $g->trang_thai_duyet = $tt;
            $g->save();
            $cu[] = $duongDan;
        }

        $this->post('/api/caregiver/kyc', $this->cccd(), ['Accept' => 'application/json'])->assertCreated();

        $gt->refresh();
        $this->assertSame(TrangThaiKyc::PENDING, $gt->trang_thai_kyc);
        $this->assertNull($gt->ly_do_huy_xac_minh);
        $this->assertSame(2, $gt->bangCap()->count());
        $this->assertSame(2, $gt->bangCap()->where('trang_thai_duyet', 'PENDING')->count());
        foreach ($cu as $duongDan) {
            Storage::disk('private')->assertMissing($duongDan);
        }
    }

    public function test_validation_file_va_ky_nang_cua_nguoi_khac(): void
    {
        $this->dangNhapNguoiGiuTre();
        $nguoiKhac = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $kyNangNguoiKhac = $nguoiKhac->kyNang()->create(['danh_muc_ky_nang_id' => DanhMucKyNang::create(['ten' => 'Vẽ', 'nhom_ky_nang' => 'NANG_KHIEU'])->id]);

        $this->post('/api/caregiver/kyc', [
            'cccd_front' => UploadedFile::fake()->create('cccd.pdf', 100, 'application/pdf'),
            'cccd_back' => UploadedFile::fake()->image('sau.jpg')->size(6000),
            'certificates' => array_fill(0, 6, UploadedFile::fake()->image('cc.jpg')),
            'certificate_skill_ids' => [$kyNangNguoiKhac->id],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cccd_front.0', 'Ảnh CCCD chỉ nhận định dạng JPG hoặc PNG.')
            ->assertJsonPath('errors.cccd_back.0', 'Ảnh CCCD không được lớn hơn 5 MB.')
            ->assertJsonPath('errors.certificates.0', 'Chỉ được tải lên tối đa 5 bằng cấp/chứng chỉ.')
            ->assertJson(fn ($json) => $json->where('errors', fn ($errors) => $errors['certificate_skill_ids.0'][0] === 'Kỹ năng liên quan không có trong hồ sơ của bạn.')->etc());
    }

    public function test_loi_giua_chung_rollback_db_va_xoa_file_vua_luu(): void
    {
        $nguoiDung = $this->dangNhapNguoiGiuTre();

        // Lưu được CCCD mặt trước rồi lỗi ở mặt sau.
        $files = Mockery::mock(PrivateFileService::class)->makePartial();
        $files->shouldReceive('luu')->once()->andReturnUsing(function () {
            Storage::disk('private')->put('kyc/tam/mat-truoc.jpg', 'x');

            return 'kyc/tam/mat-truoc.jpg';
        });
        $files->shouldReceive('luu')->andThrow(new RuntimeException('Đĩa đầy'));
        $this->app->instance(PrivateFileService::class, $files);

        try {
            app(KycService::class)->nopHoSo(
                $nguoiDung->nguoiGiuTre,
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            );
            $this->fail('Phải ném lỗi.');
        } catch (RuntimeException) {
        }

        $gt = $nguoiDung->nguoiGiuTre->fresh();
        $this->assertSame(TrangThaiKyc::NOT_SUBMITTED, $gt->trang_thai_kyc);
        $this->assertSame(0, $gt->bangCap()->count());
        Storage::disk('private')->assertMissing('kyc/tam/mat-truoc.jpg');
    }

    public function test_phu_huynh_khong_goi_duoc_api_kyc(): void
    {
        $phuHuynh = NguoiDung::factory()->phuHuynh()->create();

        $this->withToken($phuHuynh->createToken('web')->plainTextToken)
            ->getJson('/api/caregiver/kyc')
            ->assertForbidden();
    }

    public function test_file_rieng_tu_chi_mo_bang_url_ky_con_han(): void
    {
        Storage::disk('private')->put('kyc/1/a.png', 'NOI-DUNG-ANH');
        $files = app(PrivateFileService::class);

        $this->get($files->signedUrl('kyc/1/a.png'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

        $this->getJson('/api/files/private/kyc/1/a.png')
            ->assertForbidden()
            ->assertJsonPath('message', 'Liên kết đã hết hạn hoặc không hợp lệ.');

        $url = $files->signedUrl('kyc/1/a.png', 60);
        $this->travel(61)->seconds();
        $this->getJson($url)->assertForbidden();
    }

    public function test_admin_duyet_tat_ca_thi_nguoi_giu_tre_hien_cong_khai(): void
    {
        $gt = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        foreach ([LoaiGiayTo::CCCD_MAT_TRUOC, LoaiGiayTo::CCCD_MAT_SAU] as $loai) {
            $g = $gt->bangCap()->make(['loai_giay_to' => $loai, 'ten_giay_to' => 'x.png', 'duong_dan_storage' => 'kyc/x.png']);
            $g->trang_thai_duyet = TrangThaiDuyet::PENDING;
            $g->save();
        }

        app(KycService::class)->duyetTatCa($gt, auth()->user());

        $this->assertSame(1, NguoiGiuTre::congKhai()->count());
    }
}
