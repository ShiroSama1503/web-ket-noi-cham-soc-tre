<?php

namespace Database\Seeders;

use App\Enums\NhomKyNang;
use App\Models\DanhMucKyNang;
use Illuminate\Database\Seeder;

/** 10 kỹ năng mẫu (02 §7). bieu_tuong = tên icon lucide. */
class SkillCategorySeeder extends Seeder
{
    public function run(): void
    {
        $danhSach = [
            ['Chăm trẻ sơ sinh', NhomKyNang::CHAM_SOC, 'baby', 'Tắm, thay tã, pha sữa, ru ngủ cho trẻ dưới 12 tháng.'],
            ['Chăm sóc cơ bản', NhomKyNang::CHAM_SOC, 'heart-handshake', 'Trông trẻ, cho ăn, vệ sinh, chơi cùng bé.'],
            ['Kèm Toán', NhomKyNang::HOC_VAN, 'calculator', 'Kèm Toán tiểu học, ôn bài và làm bài tập về nhà.'],
            ['Kèm Tiếng Việt', NhomKyNang::HOC_VAN, 'book-open', 'Luyện đọc, viết chính tả, tập làm văn.'],
            ['Tiếng Anh giao tiếp', NhomKyNang::NGOAI_NGU, 'languages', 'Giao tiếp tiếng Anh cơ bản qua trò chơi và bài hát.'],
            ['Bơi lội', NhomKyNang::THE_THAO, 'waves', 'Dạy bơi an toàn cho trẻ từ 5 tuổi.'],
            ['Võ thuật', NhomKyNang::THE_THAO, 'swords', 'Rèn luyện thể lực và kỷ luật qua võ thuật cơ bản.'],
            ['Đàn Piano', NhomKyNang::NANG_KHIEU, 'music', 'Làm quen nốt nhạc và bài tập piano cơ bản.'],
            ['Vẽ tranh', NhomKyNang::NANG_KHIEU, 'palette', 'Vẽ màu, sáng tạo và cảm thụ thẩm mỹ.'],
            ['Sơ cấp cứu nhi khoa', NhomKyNang::KHAC, 'heart-pulse', 'Xử lý hóc dị vật, sốt, té ngã; có chứng chỉ sơ cấp cứu.'],
        ];

        foreach ($danhSach as [$ten, $nhom, $icon, $moTa]) {
            DanhMucKyNang::updateOrCreate(['ten' => $ten], [
                'nhom_ky_nang' => $nhom,
                'bieu_tuong' => $icon,
                'mo_ta' => $moTa,
                'dang_hoat_dong' => true,
            ]);
        }
    }
}
