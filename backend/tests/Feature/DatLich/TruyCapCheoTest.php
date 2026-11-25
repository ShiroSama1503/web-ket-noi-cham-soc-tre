<?php

namespace Tests\Feature\DatLich;

use App\Models\CuocTroChuyen;
use App\Models\DonDatLich;
use App\Models\KhieuNai;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\TinNhan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 08 §2.2 — người cùng vai trò nhưng không thuộc đơn/chuỗi/khiếu nại/hội thoại → 404, dữ liệu và tiền không đổi. */
class TruyCapCheoTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    private const BANG_KHONG_DUOC_DOI = [
        'don_dat_lich', 'lich_dinh_ky', 'giao_dich_thanh_toan', 'bien_dong_vi',
        'khieu_nai', 'danh_gia_phan_hoi', 'tin_nhan', 'lich_su_trang_thai_don',
    ];

    private DonDatLich $don;

    private LichDinhKy $chuoi;

    private KhieuNai $khieuNai;

    private CuocTroChuyen $hoiThoai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();

        $this->don = $this->donDatLich($this->tre, $this->gt, 'ACCEPTED');

        $sid = $this->dangNhap($this->ph)->postJson('/api/bookings', array_filter($this->payload([
            'lap_lai_so_tuan' => 3, 'phuong_thuc_thanh_toan' => null,
            'thoi_gian_bat_dau' => '2026-11-25T14:00', 'thoi_gian_ket_thuc' => '2026-11-25T16:00',
        ])))->assertCreated()->json('data.series_id');
        $this->chuoi = LichDinhKy::findOrFail($sid);

        $donKhieuNai = $this->donDatLich($this->tre, $this->gt, 'DISPUTED', [
            'thoi_gian_bat_dau' => $this->vn('2026-11-20 08:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-20 10:00'),
        ]);
        $this->khieuNai = KhieuNai::create([
            'don_dat_lich_id' => $donKhieuNai->id, 'nguoi_tao_id' => $this->ph->id, 'loai' => 'KHAC',
            'mo_ta' => 'Mô tả sự việc đủ dài để qua ràng buộc của database.',
        ]);

        $cid = $this->dangNhap($this->ph)->postJson('/api/conversations', ['booking_id' => $this->don->id])->assertCreated()->json('data.id');
        $this->postJson("/api/conversations/{$cid}/messages", ['noi_dung' => 'Tin chưa đọc.'])->assertCreated();
        $this->hoiThoai = CuocTroChuyen::findOrFail($cid);
    }

    public function test_phu_huynh_khac_khong_thao_tac_duoc(): void
    {
        $don = "/api/bookings/{$this->don->id}";
        $chuoi = "/api/recurring-bookings/{$this->chuoi->id}";
        $diem = ['diem_an_toan' => 1, 'diem_chuyen_mon' => 1, 'diem_thai_do' => 1];
        $moTa = ['mo_ta' => 'Người ngoài cố gửi báo cáo cho đơn không phải của mình.'];

        $this->kiemTraBiChan($this->phuHuynh(), $this->ph, [
            ['post', "{$don}/pay", ['khoan' => 'COC', 'dung_vi' => true]],
            ['patch', "{$don}/confirm-completion", []],
            ['get', "{$don}/cancel-preview", []],
            ['post', "{$don}/disputes", ['loai' => 'KHAC', ...$moTa]],
            ['post', "{$don}/report-no-show", $moTa],
            ['post', "{$don}/review", $diem],
            ['get', $chuoi, []],
            ['post', "{$chuoi}/pay", ['dot' => 1, 'dung_vi' => true]],
            ['get', "{$chuoi}/cancel-preview", []],
            ['patch', "{$chuoi}/cancel", ['reason' => 'Người ngoài']],
            ['post', "{$chuoi}/review", $diem],
            ['get', "/api/disputes/{$this->khieuNai->id}", []],
            ['post', "/api/disputes/{$this->khieuNai->id}/response", ['noi_dung' => 'Người ngoài phản hồi.']],
            ['patch', "/api/conversations/{$this->hoiThoai->id}/read", []],
        ]);
    }

    public function test_nguoi_giu_tre_khac_khong_thao_tac_duoc(): void
    {
        $don = "/api/bookings/{$this->don->id}";
        $chuoi = "/api/recurring-bookings/{$this->chuoi->id}";
        $moTa = ['mo_ta' => 'Người ngoài cố gửi báo cáo cho đơn không phải của mình.'];
        [$gtKhac] = $this->gtSanSang();

        $this->kiemTraBiChan($gtKhac, $this->gtNd, [
            ['patch', "{$don}/caregiver-cancel", ['reason' => 'Người ngoài']],
            ['patch', "{$don}/start", []],
            ['patch', "{$don}/finish", []],
            ['get', "{$don}/cancel-preview", []],
            ['post', "{$don}/disputes", ['loai' => 'THANH_TOAN', ...$moTa]],
            ['post', "{$don}/report-no-show", $moTa],
            ['get', $chuoi, []],
            ['patch', "{$chuoi}/accept", []],
            ['patch', "{$chuoi}/reject", ['reason' => 'Người ngoài']],
            ['get', "/api/disputes/{$this->khieuNai->id}", []],
            ['post', "/api/disputes/{$this->khieuNai->id}/response", ['noi_dung' => 'Người ngoài phản hồi.']],
            ['patch', "/api/conversations/{$this->hoiThoai->id}/read", []],
        ]);

        $this->assertNull(TinNhan::where('cuoc_tro_chuyen_id', $this->hoiThoai->id)->firstOrFail()->da_doc_luc);
    }

    public function test_hai_ben_xem_duoc_khieu_nai_va_lich_dinh_ky_cua_minh(): void
    {
        foreach ([[$this->ph, true], [$this->gtNd, false]] as [$nguoiDung, $laNguoiTao]) {
            $this->dangNhap($nguoiDung)->getJson("/api/disputes/{$this->khieuNai->id}")
                ->assertOk()
                ->assertJsonPath('data.id', $this->khieuNai->id)
                ->assertJsonPath('data.la_nguoi_tao', $laNguoiTao);

            $this->getJson("/api/recurring-bookings/{$this->chuoi->id}")
                ->assertOk()
                ->assertJsonPath('data.id', $this->chuoi->id);
        }
    }

    public function test_xem_ho_so_tai_khoan_cua_chinh_minh(): void
    {
        foreach ([$this->ph, $this->gtNd] as $nguoiDung) {
            $this->dangNhap($nguoiDung)->getJson('/api/auth/profile')
                ->assertOk()
                ->assertSee($nguoiDung->email);
        }
    }

    /**
     * Người ngoài phải nhận 404 và không đổi gì. Đối chứng: chủ sở hữu gửi đúng request đó thì
     * KHÔNG bị 401/403/404 — nếu không, 404 của người ngoài có thể chỉ do sai đường dẫn hoặc dữ liệu.
     *
     * @param  list<array{0:string, 1:string, 2:array<string, mixed>}>  $cacRequest
     */
    private function kiemTraBiChan(NguoiDung $nguoiNgoai, NguoiDung $chuSoHuu, array $cacRequest): void
    {
        foreach ($cacRequest as [$phuongThuc, $url, $duLieu]) {
            $ten = strtoupper($phuongThuc).' '.$url;
            $truoc = $this->chupDuLieu();

            $res = $this->dangNhap($nguoiNgoai)->json($phuongThuc, $url, $duLieu);

            $this->assertSame(404, $res->status(), "{$ten} (người ngoài): ".$res->getContent());
            $this->assertSame($truoc, $this->chupDuLieu(), "{$ten}: dữ liệu bị thay đổi bởi người ngoài.");

            DB::beginTransaction(); // đối chứng rồi hoàn tác để không ảnh hưởng ca sau
            $doiChung = $this->dangNhap($chuSoHuu)->json($phuongThuc, $url, $duLieu);
            DB::rollBack();

            $this->assertNotContains($doiChung->status(), [401, 403, 404, 500], "{$ten} (đối chứng chủ sở hữu): ".$doiChung->getContent());
        }
    }

    /** @return array<string, string> */
    private function chupDuLieu(): array
    {
        return collect(self::BANG_KHONG_DUOC_DOI)
            ->mapWithKeys(fn (string $bang) => [$bang => DB::table($bang)->orderBy('id')->get()->toJson()])
            ->all();
    }
}
