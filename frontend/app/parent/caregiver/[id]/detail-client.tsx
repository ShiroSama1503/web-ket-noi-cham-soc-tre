"use client";

import Link from "next/link";
import {
  ShieldCheck,
  Star,
  MapPin,
  CalendarCheck,
  CheckCircle2,
  Clock,
  Award,
  PhoneCall,
  Calendar,
  Heart,
  ChevronLeft
} from "lucide-react";

export default function CaregiverDetailClient({ id }: { id: string }) {
  // Mock detail
  const caregiver = {
    id,
    ho_ten: "Nguyễn Thị Thu Hà",
    danh_xung: "Cô Thu Hà",
    tuoi: 28,
    kinh_nghiem_nam: 5,
    dia_chi: "Phường Thảo Điền, TP. Thủ Đức, TP. Hồ Chí Minh",
    gia_theo_gio: 120000,
    diem_danh_gia: 4.9,
    so_luot_danh_gia: 46,
    kyc_verified: true,
    anh_dai_dien: "👩‍🏫",
    gioi_thieu:
      "Xin chào quý phụ huynh! Tôi là Thu Hà, tốt nghiệp khoa Giáo dục Mầm non trường ĐH Sư Phạm TP.HCM. Với hơn 5 năm gắn bó với các bé lứa tuổi 0 - 6 tuổi, tôi luôn đặt sự an toàn, kiên nhẫn và thấu hiểu tâm lý trẻ lên hàng đầu. Tôi có chứng chỉ Sơ cấp cứu hồi sức tim phổi (CPR) cho trẻ em và kinh nghiệm hướng dẫn các phương pháp giáo dục sớm (Montessori, rèn thói quen tự lập).",
    bang_cap: [
      {
        ten: "Cử nhân Giáo dục Mầm non",
        don_vi: "Đại học Sư Phạm TP. Hồ Chí Minh (Khóa 2015-2019)",
        xac_minh: true
      },
      {
        ten: "Chứng chỉ Sơ cấp cứu Nhi khoa & CPR Quốc tế",
        don_vi: "Hội Chữ Thập Đỏ Quốc Tế (Cấp lại năm 2024)",
        xac_minh: true
      },
      {
        ten: "Chứng chỉ Tiếng Anh Giao tiếp Trẻ em (IELTS 6.5)",
        don_vi: "British Council",
        xac_minh: true
      }
    ],
    ky_nang: [
      "Chăm trẻ sơ sinh",
      "Tiếng Anh giao tiếp",
      "Rèn luyện tự lập",
      "Kèm Tiếng Việt",
      "Kể chuyện & Phát triển tư duy",
      "Nấu ăn dặm khoa học"
    ],
    nhan_xet: [
      {
        id: 1,
        phu_huynh: "Mẹ Bảo Trâm (Bé Tin 3 tuổi)",
        so_sao: 5,
        ngay: "20/10/2026",
        noi_dung:
          "Cô Hà rất dịu dàng và đúng giờ. Bé Tin lúc đầu nhút nhát nhưng sau 2 buổi đã rất quấn cô. Cô còn ghi nhật ký ăn ngủ rất chi tiết gửi cho mình xem lúc đang ở văn phòng."
      },
      {
        id: 2,
        phu_huynh: "Bố Hoàng Nam (Bé Sóc 18 tháng)",
        so_sao: 5,
        ngay: "12/10/2026",
        noi_dung:
          "Kỹ năng sơ cứu và dỗ dành bé của cô rất chuyên nghiệp. Gia đình hoàn toàn an tâm khi giao bé cho cô Hà chăm sóc."
      }
    ]
  };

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
        <Link
          href="/parent/search"
          className="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-teal-700 mb-6 transition"
        >
          <ChevronLeft className="w-4 h-4" />
          Quay lại danh sách tìm kiếm
        </Link>

        {/* Bố cục 2 cột (70% Cột Trái - 30% Cột Phải Sticky) */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
          {/* CỘT TRÁI: THÔNG TIN CHI TIẾT */}
          <div className="lg:col-span-2 space-y-8">
            {/* Thẻ Header Profile */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <div className="flex flex-col sm:flex-row items-start gap-6">
                <div className="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-teal-50 border-2 border-teal-200 flex items-center justify-center text-6xl shrink-0 shadow-inner">
                  {caregiver.anh_dai_dien}
                </div>
                <div className="flex-1">
                  <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl sm:text-3xl font-extrabold text-slate-900">
                      {caregiver.danh_xung} ({caregiver.ho_ten})
                    </h1>
                    <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                      <ShieldCheck className="w-4 h-4 text-blue-600" />
                      Hồ sơ đã kiểm duyệt CCCD & Bằng cấp
                    </span>
                  </div>

                  <div className="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
                    <span className="flex items-center gap-1.5 font-medium">
                      <MapPin className="w-4 h-4 text-slate-400" />
                      {caregiver.dia_chi}
                    </span>
                    <span className="flex items-center gap-1 text-amber-500 font-bold text-base">
                      <Star className="w-4 h-4 fill-amber-400 text-amber-400" />
                      {caregiver.diem_danh_gia} ({caregiver.so_luot_danh_gia} nhận xét)
                    </span>
                  </div>

                  <div className="mt-4 flex flex-wrap gap-2">
                    {caregiver.ky_nang.map((s) => (
                      <span
                        key={s}
                        className="px-3 py-1 rounded-lg text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200"
                      >
                        {s}
                      </span>
                    ))}
                  </div>
                </div>
              </div>

              {/* Lời giới thiệu */}
              <div className="mt-8 pt-6 border-t border-slate-100">
                <h2 className="text-lg font-bold text-slate-900 mb-3">
                  Giới thiệu bản thân & Phương châm chăm sóc
                </h2>
                <p className="text-base text-slate-700 leading-relaxed">
                  {caregiver.gioi_thieu}
                </p>
              </div>
            </div>

            {/* Bảng Chứng thực bằng cấp & Xác thực */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                <Award className="w-5 h-5 text-teal-600" />
                Văn bằng & Chứng chỉ chuyên môn đã xác thực
              </h2>
              <div className="space-y-3">
                {caregiver.bang_cap.map((bc, idx) => (
                  <div
                    key={idx}
                    className="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start justify-between gap-4"
                  >
                    <div>
                      <h3 className="font-bold text-slate-900 text-base">
                        {bc.ten}
                      </h3>
                      <p className="text-sm text-slate-500 mt-0.5">{bc.don_vi}</p>
                    </div>
                    <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold shrink-0">
                      <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                      Đã xác thực
                    </span>
                  </div>
                ))}
              </div>
            </div>

            {/* Lịch biểu tuần trực quan */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <h2 className="text-xl font-bold text-slate-900 mb-2 flex items-center gap-2">
                <Calendar className="w-5 h-5 text-teal-600" />
                Lịch biểu hoạt động tuần này
              </h2>
              <p className="text-sm text-slate-500 mb-6">
                Các khung giờ hiển thị dưới đây là thời gian rảnh cố định của người giữ trẻ.
              </p>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {scheduleDays.map((sch) => (
                  <div
                    key={sch.day}
                    className="p-4 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2"
                  >
                    <span className="font-bold text-sm text-slate-900 block">
                      {sch.day}
                    </span>
                    <div className="space-y-1">
                      {sch.slots.map((sl, idx) => {
                        const isFree = sl.includes("Rảnh");
                        return (
                          <div
                            key={idx}
                            className={`text-xs px-2.5 py-1.5 rounded-lg font-medium flex items-center justify-between ${
                              isFree
                                ? "bg-emerald-50 text-emerald-800 border border-emerald-200"
                                : "bg-slate-200/70 text-slate-600"
                            }`}
                          >
                            <span>{sl}</span>
                            {isFree && <span className="font-bold text-[10px]">CÓ THỂ ĐẶT</span>}
                          </div>
                        );
                      })}
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Nhận xét & Đánh giá từ phụ huynh khác */}
            <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
              <div className="flex items-center justify-between mb-6">
                <div>
                  <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                    <Star className="w-5 h-5 text-amber-500 fill-amber-500" />
                    Đánh giá từ phụ huynh ({caregiver.so_luot_danh_gia})
                  </h2>
                  <p className="text-sm text-slate-500 mt-1">
                    Điểm trung bình: <strong className="text-slate-800 font-bold">{caregiver.diem_danh_gia}/5.0</strong> dựa trên các ca làm việc thực tế.
                  </p>
                </div>
              </div>

              <div className="space-y-4">
                {caregiver.nhan_xet.map((nx) => (
                  <div
                    key={nx.id}
                    className="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2"
                  >
                    <div className="flex items-center justify-between">
                      <span className="font-bold text-slate-900 text-sm">
                        {nx.phu_huynh}
                      </span>
                      <div className="flex items-center gap-1 text-amber-500">
                        {Array.from({ length: nx.so_sao }).map((_, i) => (
                          <Star key={i} className="w-4 h-4 fill-amber-400" />
                        ))}
                      </div>
                    </div>
                    <p className="text-sm text-slate-700 leading-relaxed">
                      &quot;{nx.noi_dung}&quot;
                    </p>
                    <span className="text-xs text-slate-400 block pt-1">
                      Ngày đánh giá: {nx.ngay}
                    </span>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* CỘT PHẢI: STICKY BOOKING CARD */}
          <div className="lg:col-span-1">
            <div className="sticky top-24 rounded-3xl bg-white p-6 sm:p-7 border-2 border-teal-600/30 shadow-lg space-y-6">
              <div>
                <span className="text-xs uppercase font-extrabold text-slate-400 block">
                  Đơn giá giữ trẻ theo giờ
                </span>
                <div className="mt-1 flex items-baseline gap-1">
                  <span className="text-3xl font-black text-orange-600">
                    {caregiver.gia_theo_gio.toLocaleString("vi-VN")}
                  </span>
                  <span className="text-base font-bold text-slate-600"> đ / giờ</span>
                </div>
                <p className="text-xs text-slate-500 mt-1">
                  * Đã bao gồm phí bảo hiểm an toàn trẻ em của nền tảng Mầm Nhỏ.
                </p>
              </div>

              <div className="rounded-2xl bg-teal-50 border border-teal-200 p-4 space-y-2 text-xs text-teal-900 font-medium">
                <div className="flex items-center gap-2">
                  <CheckCircle2 className="w-4 h-4 text-teal-600 shrink-0" />
                  <span>Chỉ đặt cọc trước 30% để giữ lịch hẹn</span>
                </div>
                <div className="flex items-center gap-2">
                  <CheckCircle2 className="w-4 h-4 text-teal-600 shrink-0" />
                  <span>Hoàn cọc 100% nếu hủy trước ca làm 24 giờ</span>
                </div>
                <div className="flex items-center gap-2">
                  <CheckCircle2 className="w-4 h-4 text-teal-600 shrink-0" />
                  <span>Bảo mẫu cập nhật ảnh nhật ký trực tiếp</span>
                </div>
              </div>

              {/* Nút Đặt lịch chính to bản 48px */}
              <Link
                href={`/parent/booking?caregiverId=${caregiver.id}`}
                className="w-full h-14 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-lg shadow-md hover:shadow-lg transition flex items-center justify-center gap-2"
              >
                <CalendarCheck className="w-6 h-6" />
                Đặt Lịch Với Cô Thu Hà
              </Link>

              {/* Nút Nhắn tin trao đổi trước */}
              <Link
                href={`/parent/chat?caregiverId=${caregiver.id}`}
                className="w-full h-12 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border-2 border-slate-200 font-bold text-sm transition flex items-center justify-center gap-2"
              >
                Nhắn Tin Trao Đổi Trước
              </Link>

              {/* Hỗ trợ nhanh */}
              <div className="pt-4 border-t border-slate-100 text-center">
                <span className="text-xs text-slate-400 block mb-1">
                  Cần tư vấn chọn người giữ trẻ?
                </span>
                <a
                  href="tel:19006868"
                  className="inline-flex items-center gap-1.5 text-xs font-bold text-rose-600 hover:underline"
                >
                  <PhoneCall className="w-3.5 h-3.5" />
                  Gọi tổng đài hỗ trợ: 1900-6868
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

