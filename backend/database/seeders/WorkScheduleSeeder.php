<?php

namespace Database\Seeders;

use App\Enums\TrangThaiNhanViec;
use App\Models\NguoiDung;
use Illuminate\Database\Seeder;

/**
 * Thời gian có thể làm việc mẫu (02 §7). Thứ: 1 = Thứ Hai … 7 = Chủ Nhật.
 *
 * Lưu ý: tài liệu muốn "người giữ trẻ 3" (chỉ cuối tuần, tạm ngưng) dùng để demo bộ lọc,
 * nhưng DemoAccountSeeder đặt người này ở KYC PENDING nên chưa hiện trong tìm kiếm (03 §4.1).
 * Nhóm cần chốt: đổi caregiver3 sang VERIFIED, hoặc thêm 1 người VERIFIED thứ 3.
 */
class WorkScheduleSeeder extends Seeder
{
    public function run(): void
    {
        // Bảo mẫu: T2–T6 07:30–11:30 và 18:00–22:00, T7 08:00–17:00.
        $this->ganLich('caregiver1@demo.local', [
            ...$this->lapLai([1, 2, 3, 4, 5], [['07:30', '11:30'], ['18:00', '22:00']]),
            ...$this->lapLai([6], [['08:00', '17:00']]),
        ]);

        // Gia sư: T3, T5 17:30–21:00; T7–CN 08:00–11:00.
        $this->ganLich('caregiver2@demo.local', [
            ...$this->lapLai([2, 4], [['17:30', '21:00']]),
            ...$this->lapLai([6, 7], [['08:00', '11:00']]),
        ], ['ghi_chu_lich' => 'Ưu tiên lịch học cố định hàng tuần']);

        // Người 3: chỉ cuối tuần, tạm ngưng đến hết tháng.
        $this->ganLich('caregiver3@demo.local', [
            ...$this->lapLai([6, 7], [['08:00', '18:00']]),
        ], [
            'trang_thai_nhan_viec' => TrangThaiNhanViec::TAM_NGUNG,
            'tam_ngung_den' => now('Asia/Ho_Chi_Minh')->endOfMonth()->toDateString(),
        ]);
    }

    /** @param list<array{thu_trong_tuan:int, gio_bat_dau:string, gio_ket_thuc:string}> $khung */
    private function ganLich(string $email, array $khung, array $caiDat = []): void
    {
        $nguoiGiuTre = NguoiDung::where('email', $email)->firstOrFail()->nguoiGiuTre;

        $nguoiGiuTre->lichLamViec()->delete();
        $nguoiGiuTre->lichLamViec()->createMany($khung);

        if ($caiDat !== []) {
            $nguoiGiuTre->update($caiDat);
        }
    }

    /** @return list<array{thu_trong_tuan:int, gio_bat_dau:string, gio_ket_thuc:string}> */
    private function lapLai(array $cacThu, array $cacKhung): array
    {
        $ketQua = [];
        foreach ($cacThu as $thu) {
            foreach ($cacKhung as [$tu, $den]) {
                $ketQua[] = ['thu_trong_tuan' => $thu, 'gio_bat_dau' => $tu, 'gio_ket_thuc' => $den];
            }
        }

        return $ketQua;
    }
}
