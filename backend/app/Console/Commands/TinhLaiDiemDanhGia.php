<?php

namespace App\Console\Commands;

use App\Services\CaregiverRatingService;
use Illuminate\Console\Command;

/** ratings:recalculate — 1 giờ/lần (03 §8.9): đồng bộ điểm tổng hợp người giữ trẻ bằng 1 câu UPDATE. */
class TinhLaiDiemDanhGia extends Command
{
    protected $signature = 'ratings:recalculate';

    protected $description = 'Đồng bộ điểm đánh giá trung bình và số lượt đánh giá của người giữ trẻ';

    public function handle(CaregiverRatingService $diem): int
    {
        $this->info('Đã cập nhật: '.$diem->refreshAll());

        return self::SUCCESS;
    }
}
