<?php

namespace App\Http\Requests\Concerns;

/**
 * Tham số "Tôi cần người vào…" (03 §7.4): need_days=2,4 + need_part=SANG|CHIEU|TOI
 * hoặc need_from/need_to=HH:mm; free_only=1 dùng giờ còn trống 2 tuần tới.
 */
trait DocNhuCauLich
{
    private const GIO = '/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/';

    protected function quyTacNhuCauLich(): array
    {
        return [
            'need_days' => ['nullable', 'string', 'regex:/^[1-7](,[1-7])*$/'],
            'need_part' => ['nullable', 'in:SANG,CHIEU,TOI', 'prohibits:need_from,need_to'],
            'need_from' => ['nullable', 'required_with:need_to', 'regex:'.self::GIO],
            'need_to' => ['nullable', 'required_with:need_from', 'regex:'.self::GIO, 'after:need_from'],
            'free_only' => ['nullable', 'boolean'],
        ];
    }

    protected function thongBaoNhuCauLich(): array
    {
        return [
            'need_days.regex' => 'Thứ cần chọn không hợp lệ (1 = Thứ 2 … 7 = Chủ Nhật).',
            'need_part.prohibits' => 'Chỉ chọn theo buổi hoặc theo giờ cụ thể, không chọn cả hai.',
            'need_from.regex' => 'Giờ bắt đầu phải có dạng HH:mm.',
            'need_to.regex' => 'Giờ kết thúc phải có dạng HH:mm.',
            'need_to.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
        ];
    }

    /**
     * Null khi không lọc theo lịch. Chỉ chọn buổi/giờ mà không chọn thứ → hiểu là cả tuần.
     *
     * @return array{thu: list<int>, buoi: ?string, tu: ?string, den: ?string, con_trong: bool}|null
     */
    public function nhuCauLich(): ?array
    {
        $coThu = filled($this->input('need_days'));
        $coKhung = filled($this->input('need_part')) || filled($this->input('need_from'));

        if (! $coThu && ! $coKhung) {
            return null;
        }

        $thu = $coThu
            ? array_values(array_unique(array_map('intval', explode(',', $this->input('need_days')))))
            : range(1, 7);
        sort($thu);

        return [
            'thu' => $thu,
            'buoi' => $this->input('need_part') ?: null,
            'tu' => $this->input('need_from') ?: null,
            'den' => $this->input('need_to') ?: null,
            'con_trong' => $this->boolean('free_only'),
        ];
    }
}
