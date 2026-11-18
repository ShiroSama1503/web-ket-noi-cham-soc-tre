<?php

namespace Tests\Feature;

use App\Enums\LoaiGiaoDich;
use App\Enums\NhaCungCap;
use App\Enums\TrangThaiGiaoDich;
use App\Exceptions\LoiNghiepVu;
use App\Filament\Resources\PaymentTransactions\Pages\ListPaymentTransactions;
use App\Models\GiaoDichThanhToan;
use App\Models\NguoiDung;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\WalletService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

class AdminFinanceResourceTest extends TestCase
{
    use RefreshDatabase;
    use TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_finance_duoc_truy_cap_giao_dich_con_moderator_bi_tu_choi(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']))
            ->get('/admin/payment-transactions')
            ->assertOk()
            ->assertSee('chế độ mô phỏng');

        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']))
            ->get('/admin/payment-transactions')
            ->assertForbidden();
    }

    public function test_finance_xem_duoc_thong_tin_nguoi_nhan_va_tai_khoan_cho_lenh_rut_tien(): void
    {
        $caregiver = $this->nguoiGiuTre();
        $caregiver->nguoiGiuTre->forceFill([
            'ten_ngan_hang' => 'Vietcombank',
            'chu_tai_khoan' => 'Nguyen Thi Ha',
            'so_tai_khoan_ma_hoa' => '0123456789',
        ])->save();
        $caregiver->forceFill(['so_du_vi' => 50000])->save();
        $payout = app(WalletService::class)->rutTien($caregiver, 25000);

        $this->actingAs(User::factory()->create(['role' => 'FINANCE']))
            ->get('/admin/payment-transactions')
            ->assertOk()
            ->assertSee($caregiver->ho_ten)
            ->assertSee($caregiver->email)
            ->assertSee('Vietcombank')
            ->assertSee('Nguyen Thi Ha')
            ->assertSee('0123456789');

        Livewire::test(ListPaymentTransactions::class)
            ->assertTableActionVisible('viewRecipient', $payout)
            ->mountTableAction('viewRecipient', $payout)
            ->assertSet('mountedActions.0.name', 'viewRecipient');
    }

    public function test_finance_gan_tien_chua_xac_dinh_vao_vi_phu_huynh(): void
    {
        $parent = NguoiDung::factory()->phuHuynh()->create();
        $transaction = $this->unknownDeposit();
        $admin = User::factory()->create(['role' => 'FINANCE']);

        app(PaymentService::class)->ganNapChuaXacDinhVaoVi($transaction, $parent, $admin, 'Đã đối chiếu với người chuyển.');

        $this->assertSame(250000, $parent->fresh()->so_du_vi);
        $this->assertSame(TrangThaiGiaoDich::SUCCEEDED, $transaction->fresh()->trang_thai);
        $this->assertDatabaseHas('bien_dong_vi', [
            'nguoi_dung_id' => $parent->id,
            'giao_dich_thanh_toan_id' => $transaction->id,
            'so_tien' => 250000,
        ]);
        $this->assertDatabaseHas('thong_bao', [
            'nguoi_dung_id' => $parent->id,
            'loai_thong_bao' => 'DA_NHAN_TIEN',
        ]);
    }

    public function test_finance_ghi_nhan_da_hoan_tien_cho_khoan_chua_xac_dinh(): void
    {
        $transaction = $this->unknownDeposit();
        $admin = User::factory()->create(['role' => 'FINANCE']);

        app(PaymentService::class)->ghiNhanHoanTienChuaXacDinh(
            $transaction,
            $admin,
            'BANK-REFUND-1',
            'Đã trả lại theo yêu cầu ngân hàng.',
        );

        $this->assertSame(TrangThaiGiaoDich::REFUNDED, $transaction->fresh()->trang_thai);
        $this->assertSame('BANK-REFUND-1', $transaction->fresh()->du_lieu_webhook['ma_doi_soat_hoan_tien']);
        $this->assertSame($admin->id, $transaction->fresh()->du_lieu_webhook['admin_action']['admin_id']);
    }

    public function test_noi_dung_chuyen_khoan_tu_giao_dich_va_ma_doi_soat_trung_khong_ap_dung_lan_hai(): void
    {
        $parent = $this->phuHuynh();
        $caregiverUser = $this->nguoiGiuTre();
        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Minh',
            'ngay_sinh' => '2021-01-01',
        ]);
        $booking = $this->donDatLich($child, $caregiverUser->nguoiGiuTre, 'ACCEPTED');
        $request = DB::transaction(fn () => app(PaymentService::class)->taoYeuCauKhoanDau($booking->load('phuHuynh')));
        $reference = 'ADMIN-BANK-'.fake()->uuid();

        $this->assertSame('COC '.$booking->id, PaymentService::noiDungYeuCau($request));

        $result = app(PaymentService::class)->nhanChuyenKhoan(
            PaymentService::noiDungYeuCau($request),
            $request->so_tien,
            $reference,
        );
        $this->assertSame('AP_DUNG', $result['ket_qua']);
        $this->assertSame(TrangThaiGiaoDich::SUCCEEDED, $request->fresh()->trang_thai);
        $this->assertSame('CONFIRMED', $booking->fresh()->trang_thai->value);

        $duplicate = app(PaymentService::class)->nhanChuyenKhoan(
            PaymentService::noiDungYeuCau($request),
            $request->so_tien,
            $reference,
        );
        $this->assertSame('DA_XU_LY_TRUOC', $duplicate['ket_qua']);
        $this->assertSame($request->so_tien, $booking->fresh()->so_tien_da_tra);
    }

    public function test_dieu_chinh_vi_co_ghi_chu_va_chan_so_du_am(): void
    {
        $parent = NguoiDung::factory()->phuHuynh()->create();
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $wallet = app(WalletService::class);

        $wallet->dieuChinhBoiAdmin($parent, $admin, 100000, 'Bù trừ theo biên bản đối soát.');
        $this->assertSame(100000, $parent->fresh()->so_du_vi);

        try {
            $wallet->dieuChinhBoiAdmin($parent, $admin, -200000, 'Điều chỉnh sai số.');
            $this->fail('Điều chỉnh không được làm số dư ví âm.');
        } catch (LoiNghiepVu $exception) {
            $this->assertSame(100000, $parent->fresh()->so_du_vi);
        }

        $this->assertDatabaseHas('bien_dong_vi', [
            'nguoi_dung_id' => $parent->id,
            'loai' => 'DIEU_CHINH_ADMIN',
            'admin_id' => $admin->id,
            'ghi_chu' => 'Bù trừ theo biên bản đối soát.',
        ]);
    }

    private function unknownDeposit(): GiaoDichThanhToan
    {
        return GiaoDichThanhToan::create([
            'loai_giao_dich' => LoaiGiaoDich::NAP_VI,
            'nha_cung_cap' => NhaCungCap::QR_WEBHOOK,
            'ma_giao_dich_noi_bo' => 'UNMATCHED-'.fake()->uuid(),
            'ma_doi_soat_ngan_hang' => 'BANK-'.fake()->unique()->numerify('########'),
            'so_tien' => 250000,
            'trang_thai' => TrangThaiGiaoDich::CHUA_XAC_DINH,
            'du_lieu_webhook' => ['noi_dung_goc' => 'KHONG NHAN DIEN DUOC'],
            'thoi_diem_thanh_toan' => now(),
        ]);
    }
}
