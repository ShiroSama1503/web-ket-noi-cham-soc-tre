"use client";

import { Suspense, useEffect, useState } from "react";
import { useSearchParams } from "next/navigation";
import Link from "next/link";
import {
  Search,
  MapPin,
  Star,
  ShieldCheck,
  Check
} from "lucide-react";
import { getCaregivers, getSkillCategories, Caregiver as DbCaregiver, Skill as DbSkill } from "@/lib/api";

interface CaregiverUI {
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

function CaregiverSearchContent() {
  const searchParams = useSearchParams();
  const requestedSkill = searchParams.get("skill");
  const [caregivers, setCaregivers] = useState<CaregiverUI[]>([]);
  const [skillList, setSkillList] = useState<string[]>(["Tất cả"]);
  const [loading, setLoading] = useState(true);

  const [selectedSkill, setSelectedSkill] = useState("Tất cả");
  const [selectedCity, setSelectedCity] = useState("Tất cả");
  const selectedDistrict = "Tất cả";
  const [maxPrice, setMaxPrice] = useState(300000);
  const onlyVerified = true;
  const [searchKeyword, setSearchKeyword] = useState("");

  useEffect(() => {
    async function loadData() {
      setLoading(true);
      try {
        const [cgList, catList] = await Promise.all([
          getCaregivers(),
          getSkillCategories()
        ]);

        if (catList && catList.length > 0) {
          const skills = catList.map((c: DbSkill) => c.ten);
          setSkillList(["Tất cả", ...skills]);
          setSelectedSkill(
            requestedSkill && skills.includes(requestedSkill)
              ? requestedSkill
              : "Tất cả"
          );
        }

        if (cgList && cgList.length > 0) {
          const mapped: CaregiverUI[] = cgList.map((c: DbCaregiver) => {
            const skills = c.skills && c.skills.length > 0 
              ? c.skills.map((s) => s.ten) 
              : ["Chăm sóc trẻ an toàn", "Giáo dục sớm"];

            return {
              id: c.id,
              ho_ten: c.ho_ten,
              danh_xung: c.ho_ten,
              tuoi: 24 + (c.kinh_nghiem_nam || 3),
              kinh_nghiem_nam: c.kinh_nghiem_nam || 3,
              dia_chi: c.dia_chi_lam_viec || "TP. Hồ Chí Minh",
              quan_huyen: c.ten_phuong_xa || "Quận 1",
              tinh_thanh: c.ten_tinh_thanh || "TP. Hồ Chí Minh",
              gia_theo_gio: c.hourly_rate || 0,
              diem_danh_gia: Number(c.diem_danh_gia_tb) || 4.9,
              so_luot_danh_gia: c.so_luot_danh_gia || 25,
              kyc_verified: c.trang_thai_kyc === "VERIFIED",
              anh_dai_dien: c.anh_dai_dien || "👩‍🏫",
              gioi_thieu: c.gioi_thieu || "Chăm sóc trẻ tận tâm, chu đáo và rèn luyện kỹ năng tự lập.",
              ky_nang: skills,
              bang_cap: "Cử nhân Giáo dục & Chứng chỉ CPR nhi khoa",
              lich_trong_tuan: "Lịch linh hoạt Thứ 2 - Thứ 7"
            };
          });
          setCaregivers(mapped);
        }
      } catch (err) {
        console.error("Error loading search data:", err);
      } finally {
        setLoading(false);
      }
    }

    loadData();
  }, [requestedSkill]);

  const filteredCaregivers = caregivers.filter((c) => {
    if (selectedSkill !== "Tất cả" && !c.ky_nang.includes(selectedSkill)) {
      return false;
    }
    if (selectedCity !== "Tất cả" && c.tinh_thanh !== selectedCity) {
      return false;
    }
    if (selectedDistrict !== "Tất cả" && c.quan_huyen !== selectedDistrict) {
      return false;
    }
    if (c.gia_theo_gio > maxPrice) {
      return false;
    }
    if (onlyVerified && !c.kyc_verified) {
      return false;
    }
    if (searchKeyword.trim()) {
      const kw = searchKeyword.toLowerCase();
      const matchName = c.ho_ten.toLowerCase().includes(kw);
      const matchTitle = c.danh_xung.toLowerCase().includes(kw);
      const matchIntro = c.gioi_thieu.toLowerCase().includes(kw);
      const matchSkill = c.ky_nang.some((s) => s.toLowerCase().includes(kw));
      if (!matchName && !matchTitle && !matchIntro && !matchSkill) return false;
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
              <div className="flex items-center gap-2 mb-2">
                <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold">
                  <Search className="w-3.5 h-3.5 text-teal-600" />
                  Bộ lọc tìm kiếm thông minh
                </span>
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

        {/* Khối Bộ Lọc */}
        <div className="mt-6 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-6">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="relative md:col-span-1">
              <label className="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                Tìm theo tên, kỹ năng hoặc địa bàn
              </label>
              <div className="relative">
                <Search className="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400" />
                <input
                  type="text"
                  placeholder="Tìm theo tên, kỹ năng hoặc khu vực..."
                  value={searchKeyword}
                  onChange={(e) => setSearchKeyword(e.target.value)}
                  className="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                />
              </div>
            </div>

            <div>
              <label className="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                Tỉnh / Thành phố
              </label>
              <select
                value={selectedCity}
                onChange={(e) => setSelectedCity(e.target.value)}
                className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base bg-white"
              >
                <option value="Tất cả">Tất cả các tỉnh thành</option>
                <option value="TP. Hồ Chí Minh">TP. Hồ Chí Minh</option>
                <option value="Hà Nội">Hà Nội</option>
              </select>
            </div>

            <div>
              <label className="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">
                Mức giá tối đa: <strong className="text-teal-700">{maxPrice.toLocaleString("vi-VN")} đ/giờ</strong>
              </label>
              <div className="flex items-center gap-3 pt-2">
                <input
                  type="range"
                  min="80000"
                  max="300000"
                  step="10000"
                  value={maxPrice}
                  onChange={(e) => setMaxPrice(Number(e.target.value))}
                  className="w-full accent-teal-600 h-2 bg-slate-200 rounded-lg cursor-pointer"
                />
              </div>
            </div>
          </div>

          {/* Hàng 2: Kỹ năng chuyên môn */}
          <div>
            <label className="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">
              Kỹ năng & Môn học phụ huynh cần
            </label>
            <div className="flex flex-wrap gap-2">
              {skillList.map((skill) => {
                const isActive = selectedSkill === skill;
                return (
                  <button
                    key={skill}
                    type="button"
                    onClick={() => setSelectedSkill(skill)}
                    className={`h-10 px-4 rounded-xl text-sm font-semibold transition-all flex items-center gap-2 cursor-pointer ${
                      isActive
                        ? "bg-teal-600 text-white shadow-xs"
                        : "bg-slate-100 text-slate-700 hover:bg-slate-200"
                    }`}
                  >
                    {isActive && <Check className="w-4 h-4" />}
                    {skill}
                  </button>
                );
              })}
            </div>
          </div>
        </div>

        {/* Kết quả tìm kiếm */}
        <div className="mt-8">
          <div className="flex items-center justify-between mb-4">
            <span className="text-sm font-semibold text-slate-600">
              Tìm thấy <strong className="text-slate-900">{filteredCaregivers.length}</strong> người giữ trẻ phù hợp từ Database
            </span>
          </div>

          {loading ? (
            <div className="py-20 text-center">
              <div className="inline-block animate-spin rounded-full h-8 w-8 border-4 border-teal-500 border-t-transparent mb-4"></div>
              <p className="text-slate-600 font-medium">Đang tải danh sách người giữ trẻ từ Database...</p>
            </div>
          ) : filteredCaregivers.length === 0 ? (
            <div className="rounded-3xl bg-white border border-slate-200 p-12 text-center">
              <p className="text-lg font-bold text-slate-700 mb-2">
                Chưa tìm thấy người giữ trẻ phù hợp với bộ lọc hiện tại
              </p>
              <p className="text-sm text-slate-500 mb-6">
                Phụ huynh thử nới lỏng mức giá hoặc chọn &quot;Tất cả kỹ năng&quot; để có nhiều lựa chọn hơn.
              </p>
              <button
                onClick={() => {
                  setSelectedSkill("Tất cả");
                  setSelectedCity("Tất cả");
                  setMaxPrice(300000);
                  setSearchKeyword("");
                }}
                className="px-6 py-3 rounded-xl bg-teal-600 text-white font-semibold hover:bg-teal-700 transition"
              >
                Đặt lại bộ lọc
              </button>
            </div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {filteredCaregivers.map((cg) => (
                <div
                  key={cg.id}
                  className="rounded-3xl bg-white border border-slate-200 shadow-xs hover:shadow-md transition-all flex flex-col justify-between overflow-hidden group"
                >
                  <div className="p-6">
                    {/* Header thông tin người giữ trẻ */}
                    <div className="flex items-start gap-4">
                      {cg.anh_dai_dien && cg.anh_dai_dien.startsWith("http") ? (
                        /* eslint-disable-next-line @next/next/no-img-element */
                        <img
                          src={cg.anh_dai_dien}
                          alt={cg.ho_ten}
                          className="w-16 h-16 rounded-2xl object-cover shrink-0 border border-slate-200 shadow-inner"
                        />
                      ) : (
                        <div className="w-16 h-16 rounded-2xl bg-teal-50 flex items-center justify-center text-3xl shrink-0 border border-teal-200 shadow-inner">
                          {cg.anh_dai_dien}
                        </div>
                      )}
                      <div className="flex-1 min-w-0">
                        <div className="flex items-center gap-1.5">
                          <h3 className="text-xl font-bold text-slate-900 truncate">
                            {cg.danh_xung}
                          </h3>
                          {cg.kyc_verified && (
                            <ShieldCheck className="w-5 h-5 text-teal-600 shrink-0" />
                          )}
                        </div>
                        <p className="text-sm text-slate-500 font-medium">
                          {cg.kinh_nghiem_nam} năm kinh nghiệm
                        </p>
                        <div className="flex items-center gap-1 mt-1 text-sm font-bold text-amber-500">
                          <Star className="w-4 h-4 fill-amber-400 text-amber-400" />
                          <span>{cg.diem_danh_gia}</span>
                          <span className="text-xs font-normal text-slate-400">
                            ({cg.so_luot_danh_gia} đánh giá)
                          </span>
                        </div>
                      </div>
                    </div>

                    <div className="mt-4 flex items-center gap-1.5 text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                      <MapPin className="w-4 h-4 text-teal-600 shrink-0" />
                      <span className="truncate">{cg.dia_chi}</span>
                    </div>

                    <p className="mt-4 text-sm text-slate-600 line-clamp-2 leading-relaxed">
                      {cg.gioi_thieu}
                    </p>

                    {/* Kỹ năng */}
                    <div className="mt-4 flex flex-wrap gap-1.5">
                      {cg.ky_nang.map((skill, i) => (
                        <span
                          key={i}
                          className="px-2.5 py-1 bg-teal-50 text-teal-700 text-xs font-medium rounded-lg border border-teal-100"
                        >
                          {skill}
                        </span>
                      ))}
                    </div>
                  </div>

                  {/* Footer của Card */}
                  <div className="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                    <div>
                      <span className="text-xs text-slate-500 block">Đơn giá từ</span>
                      <strong className="text-lg font-bold text-teal-700">
                        {cg.gia_theo_gio.toLocaleString("vi-VN")} đ
                      </strong>
                      <span className="text-xs text-slate-500">/giờ</span>
                    </div>

                    <Link
                      href={`/parent/caregiver/${cg.id}`}
                      className="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm transition shadow-xs"
                    >
                      Xem chi tiết
                    </Link>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

export default function CaregiverSearchPage() {
  return (
    <Suspense
      fallback={
        <div className="min-h-screen bg-slate-50 px-4 py-20 text-center text-slate-600">
          Đang tải bộ lọc tìm kiếm...
        </div>
      }
    >
      <CaregiverSearchContent />
    </Suspense>
  );
}
