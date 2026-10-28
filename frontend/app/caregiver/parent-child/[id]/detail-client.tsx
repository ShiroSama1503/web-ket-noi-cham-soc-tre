"use client";

import Link from "next/link";
import {
  Baby,
  PhoneCall,
  MapPin,
  ShieldAlert,
  AlertTriangle,
  Info,
  Clock,
  Heart,
  ChevronLeft,
  Navigation,
  MessageSquare
} from "lucide-react";

export default function CaregiverParentChildDetailClient({
  id
}: {
  id: string;
}) {
  const childDetail = {
    id,
    ho_ten: "Nguyễn Gia Hưng",
    biet_danh: "Bé Bắp",
    tuoi: 5,
    gioi_tinh: "Bé trai",
    nhom_mau: "O+",
    di_ung:
      "DỊ ỨNG LẠC (ĐẬU PHỘNG) MỨC ĐỘ NẶNG. Tuyệt đối không cho bé ăn bánh kẹo, kem bơ đậu phộng hoặc đồ ăn có thành phần chiết xuất từ đậu phộng.",
    benh_nen:
      "Hen suyễn nhẹ khi thay đổi thời tiết đột ngột hoặc vận động quá sức. Ống xịt định liều để trong ngăn kéo bàn học phòng khách.",
    thoi_quen:
      "Bé rất thích nghe đọc truyện tranh trước khi ngủ trưa. Không thích bị quát mắng hoặc ép ăn nhanh. Khi bé khóc chỉ cần vỗ về và cho bé uống một ngụm nước ấm.",
    mon_an_thich: "Thịt băm đúc trứng, canh rau ngót, chuối chín, sữa tươi tiệt trùng ít đường.",
    muc_tieu_phu_huynh: [
      "Không cho bé xem Ipad/Tivi quá 30 phút trong suốt ca làm việc.",
      "Kèm 45 phút phát âm tiếng Anh chủ đề con vật và màu sắc.",
      "Nhắc bé tự giác dọn đồ chơi vào rổ sau khi chơi xong."
    ],
    phu_huynh: {
      ho_ten: "Trần Thị Hạnh",
      vai_tro: "Mẹ ruột",
      sdt: "0908 123 456",
      sdt_phu: "0912 987 654 (Bố Quân)",
      dia_chi: "123 Nguyễn Văn Hưởng, Phường Thảo Điền, TP. Thủ Đức, TP.HCM",
      ghi_chu_nha:
        "Nhà phố cổng màu xám tro, bấm chuông ngoài cổng hoặc gọi số mẹ để mở cửa. Có chỗ đậu xe máy trong sân."
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-4xl">
        {/* Nút quay lại */}
        <Link
          href="/caregiver/requests"
          className="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-teal-700 mb-6 transition"
        >
          <ChevronLeft className="w-4 h-4" />
          Quay lại danh sách yêu cầu
        </Link>

        {/* Header thông tin bé */}
        <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-6">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
            <div className="flex items-center gap-4">
              <div className="w-20 h-20 rounded-3xl bg-teal-50 border-2 border-teal-200 flex items-center justify-center text-5xl shadow-inner shrink-0">
                👦
              </div>
              <div>
                <div className="flex items-center gap-3">
                  <h1 className="text-2xl sm:text-3xl font-extrabold text-slate-900">
                    {childDetail.ho_ten}
                  </h1>
                  <span className="px-3 py-1 rounded-full bg-teal-100 text-teal-800 text-xs font-bold">
                    {childDetail.biet_danh}
                  </span>
                </div>
                <p className="text-sm text-slate-500 mt-1">
                  {childDetail.tuoi} tuổi • {childDetail.gioi_tinh} • Nhóm máu {childDetail.nhom_mau}
                </p>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <Link
                href="/parent/chat"
                className="h-11 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center gap-2 transition"
              >
                <MessageSquare className="w-4 h-4 text-teal-600" />
                Nhắn tin với mẹ
              </Link>
              <a
                href={`tel:${childDetail.phu_huynh.sdt}`}
                className="h-11 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs flex items-center gap-2 transition shadow-xs"
              >
                <PhoneCall className="w-4 h-4" />
                Gọi phụ huynh
              </a>
            </div>
          </div>

          {/* CẢNH BÁO DỊ ỨNG & Y TẾ TO RÕ (Màu đỏ/vàng chuẩn quy chuẩn) */}
          <div className="space-y-4">
            <div className="rounded-2xl bg-rose-50 border-2 border-rose-300 p-5 space-y-2">
              <div className="flex items-center gap-2 text-rose-800 font-extrabold text-base">
                <ShieldAlert className="w-6 h-6 text-rose-600 shrink-0" />
                CẢNH BÁO DỊ ỨNG NẶNG (NGUY HIỂM)
              </div>
              <p className="text-base text-rose-950 font-bold leading-relaxed">
                {childDetail.di_ung}
              </p>
            </div>

            <div className="rounded-2xl bg-amber-50 border-2 border-amber-300 p-5 space-y-2">
              <div className="flex items-center gap-2 text-amber-900 font-bold text-base">
                <AlertTriangle className="w-5 h-5 text-amber-700 shrink-0" />
                Lưu ý bệnh nền & Vị trí thuốc
              </div>
              <p className="text-base text-amber-950 font-medium leading-relaxed">
                {childDetail.benh_nen}
              </p>
            </div>
          </div>

          {/* MỤC TIÊU CỦA PHỤ HUYNH TRONG CA LÀM */}
          <div className="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-3">
            <h3 className="font-bold text-slate-900 text-base flex items-center gap-2">
              <Clock className="w-5 h-5 text-teal-600" />
              Mục tiêu chăm sóc & Học tập phụ huynh mong đợi:
            </h3>
            <ul className="space-y-2">
              {childDetail.muc_tieu_phu_huynh.map((mt, idx) => (
                <li
                  key={idx}
                  className="flex items-start gap-2.5 text-sm text-slate-700 font-medium"
                >
                  <span className="text-teal-600 font-bold">✓</span>
                  <span>{mt}</span>
                </li>
              ))}
            </ul>
          </div>

          {/* THÓI QUEN & MÓN ĂN YÊU THÍCH */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="p-4 rounded-2xl bg-slate-50 border border-slate-200">
              <span className="text-xs uppercase font-bold text-slate-500 block mb-1">
                Thói quen tâm lý & Dỗ bé:
              </span>
              <p className="text-sm text-slate-800 font-medium leading-relaxed">
                {childDetail.thoi_quen}
              </p>
            </div>
            <div className="p-4 rounded-2xl bg-slate-50 border border-slate-200">
              <span className="text-xs uppercase font-bold text-slate-500 block mb-1">
                Món ăn yêu thích của bé:
              </span>
              <p className="text-sm text-slate-800 font-medium leading-relaxed">
                {childDetail.mon_an_thich}
              </p>
            </div>
          </div>
        </div>

        {/* THÔNG TIN PHỤ HUYNH & CHỈ ĐƯỜNG GOOGLE MAPS */}
        <div className="mt-8 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5">
          <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
            <MapPin className="w-5 h-5 text-teal-600" />
            Địa Chỉ Nhà & Hướng Dẫn Đường Đi
          </h2>

          <div className="space-y-3 text-sm text-slate-700">
            <p>
              Họ tên phụ huynh: <strong className="text-slate-900">{childDetail.phu_huynh.ho_ten} ({childDetail.phu_huynh.vai_tro})</strong>
            </p>
            <p>
              Địa chỉ: <strong className="text-slate-900">{childDetail.phu_huynh.dia_chi}</strong>
            </p>
            <p className="text-xs text-slate-500 italic">
              Lưu ý khi đến: {childDetail.phu_huynh.ghi_chu_nha}
            </p>
          </div>

          {/* Mô phỏng khung Bản đồ Map trực quan */}
          <div className="w-full h-56 rounded-2xl bg-slate-100 border border-slate-200 flex flex-col items-center justify-center text-slate-500 text-sm relative overflow-hidden">
            <Navigation className="w-10 h-10 text-teal-600 mb-2 animate-bounce" />
            <span className="font-bold text-slate-800">
              Bản đồ dẫn đường GPS tới nhà phụ huynh
            </span>
            <span className="text-xs text-slate-400 mt-1">
              Cách vị trí của bạn khoảng 3.2 km (ước tính 10 phút di chuyển)
            </span>

            <a
              href="https://maps.google.com"
              target="_blank"
              rel="noreferrer"
              className="mt-3 px-4 py-2 rounded-xl bg-white border border-slate-300 font-bold text-xs text-slate-700 shadow-xs hover:bg-slate-50 transition"
            >
              Mở trong ứng dụng Google Maps →
            </a>
          </div>
        </div>
      </div>
    </div>
  );
}

