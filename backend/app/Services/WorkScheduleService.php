<?php

namespace App\Services;

use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiNhanViec;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\LichLamViec;
use App\Models\NguoiGiuTre;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Thời gian có thể làm việc — thông tin hồ sơ người giữ trẻ (03 §7).
 *
 * Quy ước nội bộ: một khung giờ là [phútBắtĐầu, phútKếtThúc] tính từ 00:00 giờ VN, 0..1440
 * (1440 = "24:00"). Thứ ISO: 1 = Thứ Hai … 7 = Chủ Nhật.
 */
class WorkScheduleService
{
    /** Buổi (03 §7.2): khung "thuộc" buổi khi giao buổi với độ dài > 0. */
    public const BUOI = [
        'SANG' => [360, 720],    // 06:00–12:00
        'CHIEU' => [720, 1080],  // 12:00–18:00
        'TOI' => [1080, 1440],   // 18:00–24:00
    ];

    public const NHAN_BUOI = ['SANG' => 'Sáng', 'CHIEU' => 'Chiều', 'TOI' => 'Tối', 'CA_NGAY' => 'Cả ngày'];

    public const TEN_THU = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ Nhật'];

    public const TEN_THU_NGAN = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];

    public const SO_CHIP_TOI_DA = 3;

    // =========================================================================
    // Tiện ích phút ↔ "HH:mm"
    // =========================================================================

    /** "07:30" | "07:30:00" | "24:00" → 450 */
    public static function phut(string $gio): int
    {
        [$h, $m] = array_map('intval', explode(':', $gio));

        return $h * 60 + $m;
    }

    /** 450 → "07:30"; 1440 → "24:00" */
    public static function gio(int $phut): string
    {
        return sprintf('%02d:%02d', intdiv($phut, 60), $phut % 60);
    }

    /**
     * Gộp các khung chồng hoặc nối nhau (07:00–09:00 + 08:30–11:00 → 07:00–11:00;
     * 07:00–09:00 + 09:00–11:00 → 07:00–11:00).
     *
     * @param  list<array{0:int,1:int}>  $khung
     * @return list<array{0:int,1:int}>
     */
    public static function gop(array $khung): array
    {
        $khung = array_values(array_filter($khung, fn ($k) => $k[1] > $k[0]));
        usort($khung, fn ($a, $b) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);

        $kq = [];
        foreach ($khung as [$bd, $kt]) {
            $cuoi = count($kq) - 1;
            if ($cuoi >= 0 && $bd <= $kq[$cuoi][1]) {
                $kq[$cuoi][1] = max($kq[$cuoi][1], $kt);
            } else {
                $kq[] = [$bd, $kt];
            }
        }

        return $kq;
    }

    /**
     * A − B (cả hai đã gộp hoặc chưa).
     *
     * @param  list<array{0:int,1:int}>  $a
     * @param  list<array{0:int,1:int}>  $b
     * @return list<array{0:int,1:int}>
     */
    public static function tru(array $a, array $b): array
    {
        $kq = self::gop($a);

        foreach (self::gop($b) as [$bBd, $bKt]) {
            $moi = [];
            foreach ($kq as [$bd, $kt]) {
                if ($bKt <= $bd || $bBd >= $kt) {
                    $moi[] = [$bd, $kt];

                    continue;
                }
                if ($bBd > $bd) {
                    $moi[] = [$bd, $bBd];
                }
                if ($bKt < $kt) {
                    $moi[] = [$bKt, $kt];
                }
            }
            $kq = $moi;
        }

        return $kq;
    }

    private static function giao(array $a, array $b): bool
    {
        return min($a[1], $b[1]) > max($a[0], $b[0]);
    }

    private static function phu(array $ngoai, array $trong): bool
    {
        return $ngoai[0] <= $trong[0] && $ngoai[1] >= $trong[1];
    }

    // =========================================================================
    // Đọc & lưu thời gian làm việc (03 §7.1)
    // =========================================================================

    /** @return array<int, list<array{0:int,1:int}>> thứ (1..7) => khung đã gộp */
    public function khungTheoThu(NguoiGiuTre $gt): array
    {
        $theoThu = array_fill_keys(range(1, 7), []);

        foreach ($gt->lichLamViec as $dong) {
            /** @var LichLamViec $dong */
            $theoThu[$dong->thu_trong_tuan][] = [self::phut($dong->gio_bat_dau), self::phut($dong->gio_ket_thuc)];
        }

        return array_map(fn ($ds) => self::gop($ds), $theoThu);
    }

    /**
     * PUT /caregiver/work-schedule: thay toàn bộ lịch tuần trong 1 transaction, gộp khung,
     * cập nhật cài đặt. Đơn đã nhận nằm ngoài lịch mới VẪN GIỮ NGUYÊN — chỉ trả về để cảnh báo.
     *
     * @param  list<array{thu:int, bat_dau:string, ket_thuc:string}>  $khungGio
     * @param  array<string, mixed>  $caiDat  ghi_chu_lich, trang_thai_nhan_viec, tam_ngung_den, dat_truoc_*, nghi_giua_ca_phut
     * @return list<array{id:int, ngay:string, gio_bat_dau:string, gio_ket_thuc:string}> affected_bookings
     */
    public function luu(NguoiGiuTre $gt, array $khungGio, array $caiDat): array
    {
        $theoThu = array_fill_keys(range(1, 7), []);
        foreach ($khungGio as $k) {
            $bd = self::phut($k['bat_dau']);
            $kt = self::phut($k['ket_thuc']);

            if ($kt <= $bd || $bd % 30 !== 0 || $kt % 30 !== 0 || $kt > 1440) {
                throw LoiNghiepVu::khongHopLe('khung_gio', 'Khung giờ không hợp lệ (bước 30 phút, giờ kết thúc phải sau giờ bắt đầu).');
            }
            $theoThu[(int) $k['thu']][] = [$bd, $kt];
        }
        $theoThu = array_map(fn ($ds) => self::gop($ds), $theoThu);

        DB::transaction(function () use ($gt, $theoThu, $caiDat) {
            NguoiGiuTre::whereKey($gt->id)->lockForUpdate()->first();

            $gt->lichLamViec()->delete();
            foreach ($theoThu as $thu => $ds) {
                foreach ($ds as [$bd, $kt]) {
                    $gt->lichLamViec()->create([
                        'thu_trong_tuan' => $thu,
                        'gio_bat_dau' => self::gio($bd),
                        'gio_ket_thuc' => self::gio($kt),
                    ]);
                }
            }

            if ($caiDat !== []) {
                if (($caiDat['trang_thai_nhan_viec'] ?? null) === TrangThaiNhanViec::DANG_NHAN->value) {
                    $caiDat['tam_ngung_den'] = null;
                }
                if (array_key_exists('ghi_chu_lich', $caiDat)) {
                    $caiDat['ghi_chu_lich'] = trim((string) $caiDat['ghi_chu_lich']) ?: null;
                }
                $gt->fill($caiDat)->save();
            }
        });

        $gt->unsetRelation('lichLamViec');

        return $this->donNgoaiLich($gt, $theoThu);
    }

    /** Đơn đã nhận (ACCEPTED trở đi) trong tương lai không nằm trọn trong khung của lịch mới. */
    private function donNgoaiLich(NguoiGiuTre $gt, array $theoThu): array
    {
        return $gt->donDatLich()
            ->whereIn('trang_thai', TrangThaiDon::giuLich())
            ->where('thoi_gian_bat_dau', '>', now())
            ->orderBy('thoi_gian_bat_dau')
            ->get()
            ->filter(function (DonDatLich $don) use ($theoThu) {
                $bd = BusinessTime::toLocal($don->thoi_gian_bat_dau);
                $kt = BusinessTime::toLocal($don->thoi_gian_ket_thuc);
                $can = [$bd->hour * 60 + $bd->minute, $kt->isSameDay($bd) ? $kt->hour * 60 + $kt->minute : 1440];

                foreach ($theoThu[$bd->dayOfWeekIso] as $khung) {
                    if (self::phu($khung, $can)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(fn (DonDatLich $don) => [
                'id' => $don->id,
                'ngay' => BusinessTime::toLocal($don->thoi_gian_bat_dau)->toDateString(),
                'gio_bat_dau' => BusinessTime::toLocal($don->thoi_gian_bat_dau)->format('H:i'),
                'gio_ket_thuc' => BusinessTime::toLocal($don->thoi_gian_ket_thuc)->format('H:i'),
            ])
            ->values()
            ->all();
    }

    // =========================================================================
    // Tóm tắt (03 §7.2)
    // =========================================================================

    /**
     * Đối tượng `work_schedule` của API (04 §2.5). Cần eager load `lichLamViec`.
     *
     * @return array<string, mixed>
     */
    public function workSchedule(NguoiGiuTre $gt): array
    {
        $theoThu = $this->khungTheoThu($gt);

        $khungGio = [];
        foreach ($theoThu as $thu => $ds) {
            foreach ($ds as [$bd, $kt]) {
                $khungGio[] = ['thu' => $thu, 'bat_dau' => self::gio($bd), 'ket_thuc' => self::gio($kt)];
            }
        }

        return [
            'trang_thai_nhan_viec' => $gt->trang_thai_nhan_viec->value,
            'tam_ngung_den' => $gt->tam_ngung_den?->toDateString(),
            'ghi_chu_lich' => $gt->ghi_chu_lich,
            'dat_truoc_toi_thieu_gio' => $gt->dat_truoc_toi_thieu_gio,
            'dat_truoc_toi_da_tuan' => $gt->dat_truoc_toi_da_tuan,
            'nghi_giua_ca_phut' => $gt->nghi_giua_ca_phut,
            'khung_gio' => $khungGio,
            ...$this->tomTat($theoThu),
        ];
    }

    /**
     * @param  array<int, list<array{0:int,1:int}>>  $theoThu
     * @return array{buoi_theo_thu: array<string, list<string>>, tom_tat: string, chips: list<string>, tong_gio_tuan: int|float}
     */
    public function tomTat(array $theoThu): array
    {
        $buoiTheoThu = [];
        foreach ($theoThu as $thu => $ds) {
            $buoiTheoThu[(string) $thu] = array_values(array_filter(
                array_keys(self::BUOI),
                fn ($b) => collect($ds)->contains(fn ($k) => self::giao($k, self::BUOI[$b])),
            ));
        }

        $tongPhut = array_sum(array_map(fn ($ds) => array_sum(array_map(fn ($k) => $k[1] - $k[0], $ds)), $theoThu));
        $tongGio = round($tongPhut / 60, 1);

        return [
            'buoi_theo_thu' => $buoiTheoThu,
            'tom_tat' => $this->cauTomTat($theoThu),
            'chips' => $this->chips($buoiTheoThu),
            'tong_gio_tuan' => $tongGio == (int) $tongGio ? (int) $tongGio : $tongGio,
        ];
    }

    /** "Thứ 2 – Thứ 6: 07:30–11:30, 18:00–22:00 · Thứ 7: 08:00–17:00 · Chủ Nhật: nghỉ" */
    private function cauTomTat(array $theoThu): string
    {
        if (collect($theoThu)->flatten()->isEmpty()) {
            return 'Chưa khai báo thời gian làm việc';
        }

        // Nhóm các thứ có cùng danh sách khung, giữ thứ tự xuất hiện đầu tiên.
        $nhom = [];
        foreach ($theoThu as $thu => $ds) {
            $khoa = json_encode($ds);
            $nhom[$khoa]['thu'][] = $thu;
            $nhom[$khoa]['khung'] = $ds;
        }

        return collect($nhom)
            ->sortBy(fn ($n) => $n['khung'] === [] ? 1 : 0) // ngày nghỉ luôn ở cuối câu
            ->map(function ($n) {
                $moTa = $n['khung'] === []
                    ? 'nghỉ'
                    : implode(', ', array_map(fn ($k) => self::gio($k[0]).'–'.self::gio($k[1]), $n['khung']));

                return $this->danhSachThu($n['thu'], self::TEN_THU, ' – ').': '.$moTa;
            })
            ->implode(' · ');
    }

    /**
     * Chip ngắn (tối đa 3): "Sáng T2–T6", "Tối T2–T6", "Cả ngày T7".
     * Thứ có cả Sáng và Chiều được gom thành "Cả ngày".
     */
    private function chips(array $buoiTheoThu): array
    {
        $theoNhan = [];
        foreach ($buoiTheoThu as $thu => $buoi) {
            $nhan = in_array('SANG', $buoi, true) && in_array('CHIEU', $buoi, true)
                ? ['CA_NGAY']
                : $buoi;
            foreach ($nhan as $n) {
                $theoNhan[$n][] = (int) $thu;
            }
        }

        $thuTu = array_flip(['SANG', 'CHIEU', 'TOI', 'CA_NGAY']);

        return collect($theoNhan)
            ->map(fn ($dsThu, $nhan) => ['nhan' => $nhan, 'thu' => $dsThu])
            ->sortBy([fn ($a, $b) => $a['thu'][0] <=> $b['thu'][0], fn ($a, $b) => $thuTu[$a['nhan']] <=> $thuTu[$b['nhan']]])
            ->take(self::SO_CHIP_TOI_DA)
            ->map(fn ($c) => self::NHAN_BUOI[$c['nhan']].' '.$this->danhSachThu($c['thu'], self::TEN_THU_NGAN, '–'))
            ->values()
            ->all();
    }

    /** [1,2,3,4,5] → "T2–T6"; [2,4] → "T3, T5"; [6,7] → "T7, CN"; dãy liên tiếp ≥ 3 dùng gạch nối. */
    private function danhSachThu(array $dsThu, array $ten, string $noi): string
    {
        sort($dsThu);
        $doan = [];
        $bd = $truoc = null;

        foreach ([...$dsThu, null] as $thu) {
            if ($thu !== null && $truoc !== null && $thu === $truoc + 1) {
                $truoc = $thu;

                continue;
            }
            if ($bd !== null) {
                if ($truoc - $bd >= 2) {
                    $doan[] = $ten[$bd].$noi.$ten[$truoc];
                } else {
                    for ($i = $bd; $i <= $truoc; $i++) {
                        $doan[] = $ten[$i];
                    }
                }
            }
            $bd = $truoc = $thu;
        }

        return implode(', ', $doan);
    }

    // =========================================================================
    // Giờ còn trống thực tế (03 §7.3)
    // =========================================================================

    public function dangTamNgung(NguoiGiuTre $gt, CarbonImmutable $ngay): bool
    {
        return $gt->trang_thai_nhan_viec === TrangThaiNhanViec::TAM_NGUNG
            && ($gt->tam_ngung_den === null || $ngay->toDateString() <= $gt->tam_ngung_den->toDateString());
    }

    /** Ngày cuối cùng còn nhận đặt: hôm nay + dat_truoc_toi_da_tuan × 7 (giờ VN). */
    public function ngayCuoiNhanDat(NguoiGiuTre $gt): CarbonImmutable
    {
        return BusinessTime::now()->startOfDay()->addDays($gt->dat_truoc_toi_da_tuan * 7);
    }

    /**
     * con_trong(D) = khung(D) − đơn đã nhận (± nghỉ giữa ca) − nghỉ − trước (now + đặt trước tối thiểu).
     * Chỉ trả các ngày trong [hôm nay, ngayCuoiNhanDat]. Cần eager load `lichLamViec`.
     *
     * @return list<array{ngay:string, thu:int, con_trong: list<array{start:string,end:string}>, nghi:bool, phut: list<array{0:int,1:int}>}>
     */
    public function freeRanges(NguoiGiuTre $gt, CarbonImmutable $tuNgay, CarbonImmutable $denNgay): array
    {
        $homNay = BusinessTime::now()->startOfDay();
        $tuNgay = BusinessTime::toLocal($tuNgay)->startOfDay()->max($homNay);
        $denNgay = BusinessTime::toLocal($denNgay)->startOfDay()->min($this->ngayCuoiNhanDat($gt));

        if ($denNgay->lt($tuNgay)) {
            return [];
        }

        $theoThu = $this->khungTheoThu($gt);
        $nghiGiuaCa = $gt->nghi_giua_ca_phut;
        $moc = $tuNgay;
        $hetMoc = $denNgay->addDay();

        $donDaNhan = $gt->donDatLich()
            ->whereIn('trang_thai', TrangThaiDon::giuLich())
            ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($hetMoc->addMinutes($nghiGiuaCa)))
            ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($moc->subMinutes($nghiGiuaCa)))
            ->get(['thoi_gian_bat_dau', 'thoi_gian_ket_thuc'])
            ->map(fn ($d) => [
                BusinessTime::toLocal($d->thoi_gian_bat_dau)->subMinutes($nghiGiuaCa),
                BusinessTime::toLocal($d->thoi_gian_ket_thuc)->addMinutes($nghiGiuaCa),
            ]);

        $nghi = $gt->lichNghi()
            ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($hetMoc))
            ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($moc))
            ->get(['thoi_gian_bat_dau', 'thoi_gian_ket_thuc'])
            ->map(fn ($n) => [BusinessTime::toLocal($n->thoi_gian_bat_dau), BusinessTime::toLocal($n->thoi_gian_ket_thuc)]);

        $mocDatTruoc = BusinessTime::now()->addHours($gt->dat_truoc_toi_thieu_gio);

        $kq = [];
        for ($ngay = $tuNgay; $ngay->lte($denNgay); $ngay = $ngay->addDay()) {
            $catNghi = $this->catTheoNgay($nghi, $ngay);
            $laNgayNghi = self::gop($catNghi) === [[0, 1440]];

            $conTrong = [];
            if (! $this->dangTamNgung($gt, $ngay)) {
                $conTrong = self::tru($theoThu[$ngay->dayOfWeekIso], [
                    ...$this->catTheoNgay($donDaNhan, $ngay),
                    ...$catNghi,
                    ...$this->catTheoNgay(collect([[$ngay, $mocDatTruoc]]), $ngay),
                ]);
            }

            $kq[] = [
                'ngay' => $ngay->toDateString(),
                'thu' => $ngay->dayOfWeekIso,
                'con_trong' => array_map(fn ($k) => ['start' => self::gio($k[0]), 'end' => self::gio($k[1])], $conTrong),
                'nghi' => $laNgayNghi,
                'phut' => $conTrong,
            ];
        }

        return $kq;
    }

    /**
     * Cắt các khoảng [bắt đầu, kết thúc] (giờ VN) theo ngày → phút trong ngày.
     *
     * @param  iterable<array{0:CarbonImmutable,1:CarbonImmutable}>  $khoang
     * @return list<array{0:int,1:int}>
     */
    private function catTheoNgay(iterable $khoang, CarbonImmutable $ngay): array
    {
        $dauNgay = $ngay->startOfDay();
        $kq = [];

        foreach ($khoang as [$bd, $kt]) {
            // Làm tròn ra phía ngoài để không bao giờ báo "trống" một phút đã bị chiếm.
            $tu = (int) max(0, floor($dauNgay->diffInMinutes($bd, false)));
            $den = (int) min(1440, ceil($dauNgay->diffInMinutes($kt, false)));
            if ($den > $tu) {
                $kq[] = [$tu, $den];
            }
        }

        return $kq;
    }

    // =========================================================================
    // Độ phù hợp lịch (03 §7.4)
    // =========================================================================

    /**
     * @param  array{thu: list<int>, buoi: ?string, tu: ?string, den: ?string, con_trong: bool}  $can
     * @return array{dap_ung:int, tong:int, chi_tiet: list<array{thu:int, can:string, dap_ung:bool}>}
     */
    public function scheduleMatch(NguoiGiuTre $gt, array $can): array
    {
        $khungCan = match (true) {
            $can['buoi'] !== null => self::BUOI[$can['buoi']],
            $can['tu'] !== null => [self::phut($can['tu']), self::phut($can['den'])],
            default => null, // chỉ chọn thứ: có làm việc là đáp ứng
        };
        $nhanCan = match (true) {
            $can['buoi'] !== null => self::NHAN_BUOI[$can['buoi']],
            $can['tu'] !== null => $can['tu'].'–'.$can['den'],
            default => 'Có làm việc',
        };

        // Cả hai nguồn có cùng dạng: thứ => danh sách "ngày", mỗi ngày là danh sách khung.
        $nguon = $can['con_trong']
            ? $this->khungConTrong2Tuan($gt)
            : array_map(fn ($ds) => [$ds], $this->khungTheoThu($gt));

        $chiTiet = [];
        foreach ($can['thu'] as $thu) {
            $chiTiet[] = [
                'thu' => $thu,
                'can' => $nhanCan,
                'dap_ung' => collect($nguon[$thu] ?? [])->contains(fn ($cacKhung) => $this->dapUng($cacKhung, $khungCan, $can['buoi'] !== null)),
            ];
        }

        return [
            'dap_ung' => count(array_filter($chiTiet, fn ($c) => $c['dap_ung'])),
            'tong' => count($chiTiet),
            'chi_tiet' => $chiTiet,
        ];
    }

    /**
     * Theo buổi: giao buổi. Theo giờ cụ thể: một khung PHỦ TRỌN khung cần.
     *
     * @param  list<array{0:int,1:int}>  $cacKhung
     */
    private function dapUng(array $cacKhung, ?array $khungCan, bool $theoBuoi): bool
    {
        if ($khungCan === null) {
            return $cacKhung !== [];
        }

        foreach ($cacKhung as $khung) {
            if ($theoBuoi ? self::giao($khung, $khungCan) : self::phu($khung, $khungCan)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nguồn cho `free_only`: mỗi thứ → danh sách "các khung còn trống của từng ngày thứ đó" trong 14 ngày tới.
     * Yêu cầu đáp ứng khi ít nhất 1 ngày trùng thứ còn trống phù hợp.
     *
     * @return array<int, list<list<array{0:int,1:int}>>>
     */
    private function khungConTrong2Tuan(NguoiGiuTre $gt): array
    {
        $homNay = BusinessTime::now()->startOfDay();
        $kq = array_fill_keys(range(1, 7), []);

        foreach ($this->freeRanges($gt, $homNay, $homNay->addDays(13)) as $ngay) {
            $kq[$ngay['thu']][] = $ngay['phut'];
        }

        return $kq;
    }
}
