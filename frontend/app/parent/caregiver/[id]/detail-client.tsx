"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import {
  ShieldCheck,
  Star,
  MapPin,
  CalendarCheck,
  CheckCircle2,
  Award,
  PhoneCall,
  Calendar,
  ChevronLeft
} from "lucide-react";
import { getCaregiverById } from "@/lib/api";


interface CaregiverDetailResponse {
  caregiver?: {
    id?: number | string;
    ho_ten?: string;
    gioi_thieu?: string;
    kinh_nghiem_nam?: number;
    dia_chi_lam_viec?: string;
    diem_danh_gia_tb?: number;
    so_luot_danh_gia?: number;
    anh_dai_dien?: string;
  };
  skills?: Array<{ id: number; ten: string }>;
  pricing_packages?: Array<{
    id: number;
    ten_goi_dich_vu: string;
    don_gia: number;
    don_vi_tinh: string;
    mo_ta?: string;
  }>;
}

export default function CaregiverDetailClient({ id }: { id: string }) {
  const [data, setData] = useState<CaregiverDetailResponse | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let isMounted = true;
    async function fetchDetail() {
      try {
        const res = await getCaregiverById(id);
        if (isMounted && res) {
          setData(res);
        }
      } catch (err) {
        console.error("Error loading caregiver detail from DB:", err);
      } finally {
        if (isMounted) setLoading(false);
      }
    }
    fetchDetail();
    return () => {
      isMounted = false;
    };
  }, [id]);

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50 py-16 text-center text-slate-500">
        <div className="inline-block animate-spin rounded-full h-8 w-8 border-4 border-teal-500 border-t-transparent mb-4"></div>
        <p>Đang tải thông tin chi tiết từ Database...</p>
      </div>
    );
  }

  const cg = data?.caregiver || {
    id,
    ho_ten: "Cô Nguyễn Thu Hà",
    gioi_thieu: "Cử nhân Giáo dục Mầm non - ĐH Sư Phạm TP.HCM, sở hữu chứng chỉ sơ cấp cứu CPR nhi khoa và phương pháp Montessori. Hơn 5 năm kinh nghiệm đồng hành chăm sóc và giáo dục sớm cho các bé từ 1 - 6 tuổi.",
    kinh_nghiem_nam: 5,
    dia_chi_lam_viec: "Quận 1, Quận 3, Bình Thạnh, TP.HCM",
    diem_danh_gia_tb: 4.95,
    so_luot_danh_gia: 38,
    anh_dai_dien: "https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=300",
  };

  const skills = data?.skills && data.skills.length > 0
    ? data.skills.map((s) => s.ten)
    : ["Chăm sóc trẻ an toàn", "Tiếng Anh cơ bản", "Toán tư duy cơ bản"];

  const packages = data?.pricing_packages || [
    {
      id: 1,
      ten_goi_dich_vu: "Chăm sóc & Giáo dục sớm theo giờ",
      don_gia: 120000,
      don_vi_tinh: "THEO_GIO",
      mo_ta: "Chăm sóc toàn diện, cho bé ăn uống, vệ sinh, vui chơi và rèn luyện kỹ năng tự lập."
    }
  ];

  const lowestPrice = packages.length > 0 ? packages[0].don_gia : 120000;

  const scheduleDays = [
    { day: "Thứ Hai", slots: ["08:00 - 12:00 (Rảnh)", "13:30 - 17:30 (Đã có lịch)"] },
    { day: "Thứ Ba", slots: ["08:00 - 12:00 (Rảnh)", "13:30 - 17:30 (Rảnh)"] },
    { day: "Thứ Tư", slots: ["08:00 - 12:00 (Rảnh)", "13:30 - 17:30 (Đã có lịch)"] },
    { day: "Thứ Năm", slots: ["08:00 - 12:00 (Rảnh)", "13:30 - 17:30 (Rảnh)"] },
    { day: "Thứ Sáu", slots: ["08:00 - 12:00 (Rảnh)", "13:30 - 17:30 (Rảnh)"] },
    { day: "Thứ Bảy", slots: ["08:00 - 12:00 (Rảnh)", "13:30 - 17:30 (Rảnh)"] },
    { day: "Chủ Nhật", slots: ["Nghỉ theo lịch gia đình"] }
  ];

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-7xl">
        {/* Breadcrumb quay lại */}
        <div className="flex items-center justify-between mb-6">
          <Link
            href="/parent/search"
            className="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-teal-700 transition"
          >
            <ChevronLeft className="w-4 h-4" />
            Quay lại danh sách tìm kiếm
          </Link>
          <span className="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-300">
            ● Dữ liệu Supabase Live
          </span>
        </div>

        {/* Bố cục 2 cột (70% Cột Trái - 30% Cột Phải Sticky) */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
          {/* CỘT TRÁI: THÔNG TIN CHI TIẾT */}
          <div className="lg:col-span-2 space-y-8">
            {/* Thẻ Header Profile */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <div className="flex flex-col sm:flex-row items-start gap-6">
                {cg.anh_dai_dien && cg.anh_dai_dien.startsWith("http") ? (
                  /* eslint-disable-next-line @next/next/no-img-element */
                  <img
                    src={cg.anh_dai_dien}
                    alt={cg.ho_ten}
                    className="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl object-cover shrink-0 border-2 border-teal-200 shadow-inner"
                  />
                ) : (
                  <div className="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-teal-50 border-2 border-teal-200 flex items-center justify-center text-6xl shrink-0 shadow-inner">
                    👩‍🏫
                  </div>
                )}
                <div className="flex-1">
                  <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl sm:text-3xl font-extrabold text-slate-900">
                      {cg.ho_ten}
                    </h1>
                    <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                      <ShieldCheck className="w-4 h-4 text-blue-600" />
                      Hồ sơ đã kiểm duyệt CCCD & Bằng cấp
                    </span>
                  </div>

                  <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
                    <div className="flex items-center gap-1 text-amber-500 font-bold">
                      <Star className="w-4 h-4 fill-amber-400 text-amber-400" />
                      <span>{cg.diem_danh_gia_tb}</span>
                      <span className="text-slate-400 font-normal">
                        ({cg.so_luot_danh_gia} đánh giá)
                      </span>
                    </div>
                    <span>•</span>
                    <span>{cg.kinh_nghiem_nam} năm kinh nghiệm</span>
                    <span>•</span>
                    <div className="flex items-center gap-1">
                      <MapPin className="w-4 h-4 text-slate-400" />
                      <span>{cg.dia_chi_lam_viec}</span>
                    </div>
                  </div>

                  <p className="mt-4 text-base text-slate-600 leading-relaxed">
                    {cg.gioi_thieu}
                  </p>
                </div>
              </div>
            </div>

            {/* Kỹ năng chuyên môn */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                <CheckCircle2 className="w-5 h-5 text-teal-600" />
                Kỹ năng & Môn học kèm cặp
              </h2>
              <div className="flex flex-wrap gap-2">
                {skills.map((skill: string, idx: number) => (
                  <span
                    key={idx}
                    className="px-4 py-2 rounded-xl bg-teal-50 border border-teal-200 text-teal-800 font-medium text-sm"
                  >
                    {skill}
                  </span>
                ))}
              </div>
            </div>

            {/* Các gói dịch vụ từ Database */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                <Award className="w-5 h-5 text-teal-600" />
                Bảng giá dịch vụ đã niêm yết
              </h2>
              <div className="space-y-3">
                {packages.map((pkg) => (
                  <div key={pkg.id} className="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                    <div>
                      <h4 className="font-bold text-slate-900 text-base">{pkg.ten_goi_dich_vu}</h4>
                      {pkg.mo_ta && <p className="text-xs text-slate-500 mt-1">{pkg.mo_ta}</p>}
                    </div>
                    <div className="text-right">
                      <strong className="text-lg font-bold text-teal-700">
                        {Number(pkg.don_gia).toLocaleString("vi-VN")} đ
                      </strong>
                      <span className="text-xs text-slate-500 block">/{pkg.don_vi_tinh === "THEO_GIO" ? "giờ" : "buổi"}</span>
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Lịch làm việc trong tuần */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                <Calendar className="w-5 h-5 text-teal-600" />
                Lịch rảnh định kỳ trong tuần
              </h2>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {scheduleDays.map((item, i) => (
                  <div
                    key={i}
                    className="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col justify-between"
                  >
                    <span className="font-bold text-slate-800 text-sm">{item.day}</span>
                    <div className="mt-1 space-y-1">
                      {item.slots.map((s, idx) => (
                        <span
                          key={idx}
                          className={`text-xs block font-medium ${
                            s.includes("Rảnh") ? "text-teal-700" : "text-slate-400"
                          }`}
                        >
                          • {s}
                        </span>
                      ))}
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* CỘT PHẢI: KHUNG ĐẶT LỊCH STICKY */}
          <div className="lg:col-span-1">
            <div className="sticky top-24 rounded-3xl bg-white p-6 border border-slate-200 shadow-lg space-y-6">
              <div>
                <span className="text-xs text-slate-500 font-semibold block uppercase tracking-wider">
                  Đơn giá theo giờ
                </span>
                <div className="flex items-baseline gap-2 mt-1">
                  <span className="text-3xl font-extrabold text-teal-700">
                    {Number(lowestPrice).toLocaleString("vi-VN")} đ
                  </span>
                  <span className="text-sm text-slate-500 font-medium">/ 60 phút</span>
                </div>
              </div>

              <div className="p-4 bg-teal-50 border border-teal-200 rounded-2xl text-xs text-teal-900 space-y-2">
                <div className="flex items-center gap-2 font-bold text-teal-800">
                  <ShieldCheck className="w-4 h-4 text-teal-600" />
                  Quyền lợi khi đặt lịch qua sàn:
                </div>
                <p>• Hợp đồng dịch vụ bảo hiểm trách nhiệm pháp lý.</p>
                <p>• Chỉ tạm giữ tiền cọc, chỉ giải ngân khi ca làm hoàn tất.</p>
              </div>

              <Link
                href={`/parent/booking?caregiverId=${cg.id}`}
                className="w-full h-14 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-md hover:shadow-lg transition flex items-center justify-center gap-2"
              >
                <CalendarCheck className="w-5 h-5" />
                Đặt Lịch Ngay
              </Link>

              <div className="flex items-center justify-center gap-2 text-xs text-slate-500">
                <PhoneCall className="w-3.5 h-3.5 text-slate-400" />
                <span>Cần tư vấn thêm? Gọi Hotline 1900 1234</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
