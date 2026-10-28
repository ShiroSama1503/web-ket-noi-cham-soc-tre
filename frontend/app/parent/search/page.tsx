"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Search,
  Filter,
  MapPin,
  Star,
  ShieldCheck,
  CalendarCheck,
  Award,
  ChevronRight,
  SlidersHorizontal,
  Check,
  Sparkles
} from "lucide-react";

interface Caregiver {
  id: number;
  ho_ten: string;
  danh_xung: string;
  tuoi: number;
  kinh_nghiem_nam: number;
  dia_chi: string;
  quan_huyen: string;
  tinh_thanh: string;
  gia_theo_gio: number;
  diem_danh_gia: number;
  so_luot_danh_gia: number;
  kyc_verified: boolean;
  anh_dai_dien: string;
  gioi_thieu: string;
  ky_nang: string[];
  bang_cap: string;
  lich_trong_tuan: string;
}

const mockCaregivers: Caregiver[] = [
  {
    id: 1,
    ho_ten: "Nguyễn Thị Thu Hà",
    danh_xung: "Cô Thu Hà",
    tuoi: 28,
    kinh_nghiem_nam: 5,
    dia_chi: "Phường Thảo Điền",
    quan_huyen: "TP. Thủ Đức",
    tinh_thanh: "TP. Hồ Chí Minh",
    gia_theo_gio: 120000,
    diem_danh_gia: 4.9,
    so_luot_danh_gia: 46,
    kyc_verified: true,
    anh_dai_dien: "👩‍🏫",
    gioi_thieu: "Tốt nghiệp ĐH Sư Phạm Mầm Non. Có chứng chỉ sơ cấp cứu nhi khoa quốc tế. Yêu trẻ, kiên nhẫn và có phương pháp kích hoạt ngôn ngữ sớm.",
    ky_nang: ["Chăm trẻ sơ sinh", "Tiếng Anh giao tiếp", "Rèn luyện tự lập", "Kèm Tiếng Việt"],
    bang_cap: "Cử nhân Giáo dục Mầm non - ĐH Sư Phạm TP.HCM",
    lich_trong_tuan: "Rảnh các buổi sáng & cuối tuần"
  },
  {
    id: 2,
    ho_ten: "Trần Minh Quân",
    danh_xung: "Thầy Quân",
    tuoi: 26,
    kinh_nghiem_nam: 4,
    dia_chi: "Phường Bến Nghé",
    quan_huyen: "Quận 1",
    tinh_thanh: "TP. Hồ Chí Minh",
    gia_theo_gio: 150000,
    diem_danh_gia: 4.95,
    so_luot_danh_gia: 32,
    kyc_verified: true,
    anh_dai_dien: "👨‍🏫",
    gioi_thieu: "Giáo viên thể chất & huấn luyện viên bơi lội cấp cứu thủy nạn. Chuyên kèm các bé vận động giải phóng năng lượng và dạy bơi an toàn.",
    ky_nang: ["Bơi lội", "Rèn luyện thể thao", "Kỹ năng sống", "Kèm Toán"],
    bang_cap: "Cử nhân GD Thể chất & Bằng Cứu hộ Bơi lội",
    lich_trong_tuan: "Rảnh chiều Thứ 2, 4, 6 & Thứ 7"
  },
  {
    id: 3,
    ho_ten: "Lê Hoàng Yến",
    danh_xung: "Cô Hoàng Yến",
    tuoi: 32,
    kinh_nghiem_nam: 8,
    dia_chi: "Phường Tân Phong",
    quan_huyen: "Quận 7",
    tinh_thanh: "TP. Hồ Chí Minh",
    gia_theo_gio: 140000,
    diem_danh_gia: 4.88,
    so_luot_danh_gia: 58,
    kyc_verified: true,
    anh_dai_dien: "👩‍🎨",
    gioi_thieu: "Tốt nghiệp Nhạc viện & Mỹ thuật ứng dụng. Nhận giữ trẻ kiêm dạy đàn Piano căn bản và vẽ tranh màu nước cho trẻ từ 4 - 10 tuổi.",
    ky_nang: ["Đàn Piano", "Vẽ tranh", "Kèm bài tập về nhà", "Kể chuyện"],
    bang_cap: "Trung cấp Âm nhạc & Chứng chỉ Mỹ thuật Nhi đồng",
    lich_trong_tuan: "Rảnh cả ngày Thứ 3, 5, Chủ Nhật"
  },
  {
    id: 4,
    ho_ten: "Đặng Mai Phương",
    danh_xung: "Cô Mai Phương",
    tuoi: 24,
    kinh_nghiem_nam: 3,
    dia_chi: "Phường 25",
    quan_huyen: "Quận Bình Thạnh",
    tinh_thanh: "TP. Hồ Chí Minh",
    gia_theo_gio: 100000,
    diem_danh_gia: 4.85,
    so_luot_danh_gia: 24,
    kyc_verified: true,
    anh_dai_dien: "👩‍⚕️",
    gioi_thieu: "Cử nhân Điều dưỡng Nhi khoa. Rất cẩn thận trong việc theo dõi thực đơn dinh dưỡng, sơ cứu hóc dị vật và chăm sóc trẻ ốm sốt.",
    ky_nang: ["Chăm trẻ sơ sinh", "Chăm sóc y tế", "Nấu ăn dinh dưỡng", "Tập nói"],
    bang_cap: "Cử nhân Điều dưỡng Đa khoa (Chuyên khoa Nhi)",
    lich_trong_tuan: "Rảnh các ngày trong tuần (8h - 17h)"
  },
  {
    id: 5,
    ho_ten: "Vũ Hải Đăng",
    danh_xung: "Thầy Hải Đăng",
    tuoi: 29,
    kinh_nghiem_nam: 6,
    dia_chi: "Phường Dịch Vọng Hậu",
    quan_huyen: "Cầu Giấy",
    tinh_thanh: "Hà Nội",
    gia_theo_gio: 135000,
    diem_danh_gia: 4.92,
    so_luot_danh_gia: 39,
    kyc_verified: true,
    anh_dai_dien: "👨‍🔬",
    gioi_thieu: "Thầy giáo trẻ đam mê khoa học STEAM cho trẻ em. Dạy kèm toán tư duy, lắp ráp robot lego và giúp các bé giảm phụ thuộc màn hình điện thoại.",
    ky_nang: ["Kèm Toán", "Khoa học STEAM", "Tiếng Anh giao tiếp", "Cờ vua"],
    bang_cap: "Thạc sĩ Giáo dục STEAM - ĐH Quốc Gia Hà Nội",
    lich_trong_tuan: "Rảnh tối Thứ 2 - Thứ 6 & Cả ngày Chủ Nhật"
  }
];

const availableSkills = [
  "Tất cả",
  "Chăm trẻ sơ sinh",
  "Tiếng Anh giao tiếp",
  "Kèm Toán",
  "Kèm Tiếng Việt",
  "Bơi lội",
  "Đàn Piano",
  "Vẽ tranh",
  "Rèn luyện thể thao",
  "Rèn luyện tự lập"
];

export default function CaregiverSearchPage() {
  const [selectedSkill, setSelectedSkill] = useState("Tất cả");
  const [selectedCity, setSelectedCity] = useState("TP. Hồ Chí Minh");
  const [selectedDistrict, setSelectedDistrict] = useState("Tất cả");
  const [maxPrice, setMaxPrice] = useState(200000);
  const [onlyVerified, setOnlyVerified] = useState(true);
  const [searchKeyword, setSearchKeyword] = useState("");

  const filteredCaregivers = mockCaregivers.filter((c) => {
    // Filter by skill
    if (selectedSkill !== "Tất cả" && !c.ky_nang.includes(selectedSkill)) {
      return false;
    }
    // Filter by city
    if (selectedCity !== "Tất cả" && c.tinh_thanh !== selectedCity) {
      return false;
    }
    // Filter by district
    if (selectedDistrict !== "Tất cả" && c.quan_huyen !== selectedDistrict) {
      return false;
    }
    // Filter by max price
    if (c.gia_theo_gio > maxPrice) {
      return false;
    }
    // Filter by KYC
    if (onlyVerified && !c.kyc_verified) {
      return false;
    }
    // Filter by keyword
    if (searchKeyword.trim()) {
      const kw = searchKeyword.toLowerCase();
      const matchName = c.ho_ten.toLowerCase().includes(kw);
      const matchTitle = c.danh_xung.toLowerCase().includes(kw);
      const matchSkill = c.ky_nang.some((s) => s.toLowerCase().includes(kw));
      if (!matchName && !matchTitle && !matchSkill) return false;
    }
    return true;
  });

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-7xl">
        {/* Header giới thiệu */}
        <div className="pb-6 border-b border-slate-200">
          <div className="flex flex-wrap items-center justify-between gap-4">
            <div>
              <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
                <Search className="w-3.5 h-3.5 text-teal-600" />
                Bộ lọc tìm kiếm thông minh
              </div>
              <h1 className="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                Tìm Người Giữ Trẻ & Gia Sư Kỹ Năng
              </h1>
              <p className="mt-2 text-base text-slate-600">
                100% hồ sơ hiển thị đều có chứng minh nhân dân/CCCD và bằng cấp đã được chuyên viên Mầm Nhỏ kiểm duyệt.
              </p>
            </div>

            <div className="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2.5 rounded-2xl text-sm font-semibold">
              <ShieldCheck className="w-5 h-5 text-emerald-600" />
              Cam kết an toàn & Hợp đồng điện tử
            </div>
          </div>
        </div>

        {/* Khối Bộ Lọc To Bản Dễ Bấm (Thân thiện với phụ huynh trung niên) */}
        <div className="mt-6 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-6">
          {/* Hàng 1: Ô tìm kiếm từ khóa & Dropdown địa điểm */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="relative md:col-span-1">
              <label className="block text-sm font-bold text-slate-800 mb-1">
                Tên bảo mẫu hoặc môn cần kèm
              </label>
              <div className="relative">
                <Search className="w-5 h-5 text-slate-400 absolute left-4 top-3.5" />
                <input
                  type="text"
                  placeholder="Ví dụ: Cô Thu Hà, Tiếng Anh, Bơi..."
                  value={searchKeyword}
                  onChange={(e) => setSearchKeyword(e.target.value)}
                  className="w-full h-12 pl-12 pr-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                />
              </div>
            </div>

            <div>
              <label className="block text-sm font-bold text-slate-800 mb-1">
                Tỉnh / Thành phố
              </label>
              <select
                value={selectedCity}
                onChange={(e) => {
                  setSelectedCity(e.target.value);
                  setSelectedDistrict("Tất cả");
                }}
                className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base bg-white"
              >
                <option value="Tất cả">Tất cả các tỉnh thành</option>
                <option value="TP. Hồ Chí Minh">TP. Hồ Chí Minh</option>
                <option value="Hà Nội">Hà Nội</option>
              </select>
            </div>

            <div>
              <label className="block text-sm font-bold text-slate-800 mb-1">
                Quận / Huyện
              </label>
              <select
                value={selectedDistrict}
                onChange={(e) => setSelectedDistrict(e.target.value)}
                className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base bg-white"
              >
                <option value="Tất cả">Tất cả quận huyện</option>
                {selectedCity === "TP. Hồ Chí Minh" && (
                  <>
                    <option value="Quận 1">Quận 1</option>
                    <option value="Quận 7">Quận 7</option>
                    <option value="TP. Thủ Đức">TP. Thủ Đức</option>
                    <option value="Quận Bình Thạnh">Quận Bình Thạnh</option>
                  </>
                )}
                {selectedCity === "Hà Nội" && (
                  <>
                    <option value="Cầu Giấy">Cầu Giấy</option>
                    <option value="Đống Đa">Đống Đa</option>
                    <option value="Tây Hồ">Tây Hồ</option>
                  </>
                )}
              </select>
            </div>
          </div>

          {/* Hàng 2: Bộ lọc kỹ năng dạng Checkbox Pill nút to */}
          <div>
            <label className="block text-sm font-bold text-slate-800 mb-2">
              Kỹ năng chuyên môn mong muốn:
            </label>
            <div className="flex flex-wrap gap-2 sm:gap-3">
              {availableSkills.map((skill) => {
                const isActive = selectedSkill === skill;
                return (
                  <button
                    key={skill}
                    type="button"
                    onClick={() => setSelectedSkill(skill)}
                    className={`h-11 px-4 sm:px-5 rounded-xl text-sm font-semibold transition-all flex items-center gap-2 ${
                      isActive
                        ? "bg-teal-600 text-white shadow-sm ring-2 ring-teal-600 ring-offset-1"
                        : "bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200"
                    }`}
                  >
                    {isActive && <Check className="w-4 h-4 stroke-[3]" />}
                    {skill}
                  </button>
                );
              })}
            </div>
          </div>

          {/* Hàng 3: Khoảng giá & Tùy chọn chỉ hiện Verified */}
          <div className="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div className="flex-1 max-w-md">
              <div className="flex items-center justify-between mb-2">
                <span className="text-sm font-bold text-slate-800">
                  Mức giá tối đa:
                </span>
                <span className="text-base font-extrabold text-orange-600">
                  {maxPrice.toLocaleString("vi-VN")} đ / giờ
                </span>
              </div>
              <input
                type="range"
                min={80000}
                max={250000}
                step={10000}
                value={maxPrice}
                onChange={(e) => setMaxPrice(Number(e.target.value))}
                className="w-full accent-teal-600 cursor-pointer"
              />
              <div className="flex justify-between text-xs text-slate-400 mt-1">
                <span>80.000 đ</span>
                <span>150.000 đ</span>
                <span>250.000 đ</span>
              </div>
            </div>

            <label className="inline-flex items-center gap-3 cursor-pointer select-none">
              <input
                type="checkbox"
                checked={onlyVerified}
                onChange={(e) => setOnlyVerified(e.target.checked)}
                className="w-5 h-5 rounded-md accent-teal-600 cursor-pointer"
              />
              <span className="text-sm font-bold text-slate-800">
                Chỉ hiện người giữ trẻ đã cấp tích xanh KYC
              </span>
            </label>
          </div>
        </div>

        {/* Thống kê kết quả tìm kiếm */}
        <div className="mt-8 flex items-center justify-between">
          <p className="text-base text-slate-700">
            Tìm thấy <strong className="text-teal-700 font-extrabold">{filteredCaregivers.length}</strong> người giữ trẻ phù hợp tiêu chí của gia đình
          </p>
        </div>

        {/* Lưới danh sách Card người giữ trẻ (3 Cột) */}
        {filteredCaregivers.length === 0 ? (
          <div className="mt-8 rounded-3xl bg-white border border-slate-200 p-12 text-center">
            <p className="text-lg font-bold text-slate-700">
              Không tìm thấy người giữ trẻ phù hợp với bộ lọc hiện tại.
            </p>
            <p className="text-sm text-slate-500 mt-2">
              Hãy thử nới rộng khoảng giá hoặc chọn kỹ năng &quot;Tất cả&quot;.
            </p>
          </div>
        ) : (
          <div className="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {filteredCaregivers.map((cg) => (
              <div
                key={cg.id}
                className="group rounded-3xl border border-slate-200 bg-white p-6 shadow-xs hover:shadow-xl hover:border-teal-300 transition-all flex flex-col justify-between"
              >
                <div>
                  {/* Avatar, Tên & Verified Badge */}
                  <div className="flex items-start gap-4">
                    <div className="w-18 h-18 rounded-2xl bg-teal-50 border-2 border-teal-200 flex items-center justify-center text-4xl shrink-0 shadow-inner group-hover:scale-105 transition-transform">
                      {cg.anh_dai_dien}
                    </div>
                    <div className="flex-1">
                      <div className="flex items-center gap-2">
                        <h2 className="text-xl font-bold text-slate-900 group-hover:text-teal-700 transition-colors">
                          {cg.danh_xung}
                        </h2>
                      </div>
                      <p className="text-xs text-slate-500 font-medium mt-0.5">
                        {cg.ho_ten} • {cg.tuoi} tuổi
                      </p>

                      {/* Verified Badge chuẩn tài liệu */}
                      {cg.kyc_verified && (
                        <div className="mt-2 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                          <ShieldCheck className="w-3.5 h-3.5 text-blue-600" />
                          Đã xác thực CCCD & Bằng cấp
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Địa điểm & Kinh nghiệm */}
                  <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                    <span className="flex items-center gap-1 font-medium">
                      <MapPin className="w-4 h-4 text-slate-400" />
                      {cg.quan_huyen}, {cg.tinh_thanh}
                    </span>
                    <span className="flex items-center gap-1 font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                      <Award className="w-3.5 h-3.5 text-emerald-600" />
                      {cg.kinh_nghiem_nam} năm kinh nghiệm
                    </span>
                  </div>

                  {/* Giới thiệu ngắn */}
                  <p className="mt-3 text-sm text-slate-600 leading-relaxed line-clamp-2">
                    {cg.gioi_thieu}
                  </p>

                  {/* Bằng cấp */}
                  <div className="mt-3 text-xs bg-slate-50 border border-slate-200 p-2.5 rounded-xl text-slate-700 font-medium">
                    🎓 <strong className="text-slate-800">Trình độ:</strong> {cg.bang_cap}
                  </div>

                  {/* Danh sách thẻ kỹ năng nổi bật */}
                  <div className="mt-4 flex flex-wrap gap-1.5">
                    {cg.ky_nang.map((skill) => (
                      <span
                        key={skill}
                        className="px-2.5 py-1 rounded-lg text-xs font-medium bg-teal-50 text-teal-800 border border-teal-200"
                      >
                        {skill}
                      </span>
                    ))}
                  </div>
                </div>

                {/* Footer của Card: Giá tiền & Nút Đặt lịch */}
                <div className="mt-6 pt-5 border-t border-slate-100">
                  <div className="flex items-end justify-between mb-4">
                    <div>
                      <span className="text-xs uppercase font-bold text-slate-400 block">
                        Đơn giá niêm yết
                      </span>
                      <span className="text-2xl font-black text-orange-600">
                        {cg.gia_theo_gio.toLocaleString("vi-VN")}
                      </span>
                      <span className="text-sm font-semibold text-slate-500"> đ / giờ</span>
                    </div>

                    {/* Đánh giá sao to bản */}
                    <div className="text-right">
                      <div className="flex items-center gap-1 text-amber-500 font-black text-base justify-end">
                        <Star className="w-5 h-5 fill-amber-400 text-amber-400" />
                        <span>{cg.diem_danh_gia}</span>
                      </div>
                      <span className="text-xs text-slate-400">
                        ({cg.so_luot_danh_gia} đánh giá)
                      </span>
                    </div>
                  </div>

                  {/* Các nút hành động đạt chuẩn h-12 */}
                  <div className="grid grid-cols-2 gap-2">
                    <Link
                      href={`/parent/caregiver/${cg.id}`}
                      className="h-12 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border-2 border-slate-200 font-bold text-sm transition-all flex items-center justify-center text-center"
                    >
                      Xem Hồ Sơ
                    </Link>
                    <Link
                      href={`/parent/booking?caregiverId=${cg.id}`}
                      className="h-12 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-xs transition-all flex items-center justify-center gap-1.5"
                    >
                      <CalendarCheck className="w-4 h-4" />
                      Đặt Lịch Ngay
                    </Link>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}

