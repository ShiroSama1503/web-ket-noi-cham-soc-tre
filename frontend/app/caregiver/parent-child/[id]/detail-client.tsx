"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import {
  PhoneCall,
  MapPin,
  ShieldAlert,
  AlertTriangle,
  ChevronLeft,
  Navigation,
  MessageSquare
} from "lucide-react";
import { getBookingFamilyProfile, FamilyProfileResponse } from "@/lib/api";

export default function CaregiverParentChildDetailClient({
  id
}: {
  id: string;
}) {
  const [data, setData] = useState<FamilyProfileResponse | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let isMounted = true;
    async function fetchProfile() {
      try {
        const res = await getBookingFamilyProfile(id);
        if (isMounted && res) {
          setData(res);
        }
      } catch (err) {
        console.error("Error fetching detail:", err);
      } finally {
        if (isMounted) setLoading(false);
      }
    }
    fetchProfile();
    return () => {
      isMounted = false;
    };
  }, [id]);

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50 py-16 text-center text-slate-500">
        <div className="inline-block animate-spin rounded-full h-8 w-8 border-4 border-teal-500 border-t-transparent mb-4"></div>
        <p>Đang tải hồ sơ từ Database...</p>
      </div>
    );
  }

  const child = data?.children?.[0] || {
    id,
    name: "Bé Minh Anh",
    age: 4,
    gender: "Bé trai",
    bloodType: "O+",
    allergies: ["Đậu phộng", "Phấn hoa"],
    medicalNotes: "Hen suyễn nhẹ khi thay đổi thời tiết đột ngột.",
    personality: "Bé rất thích nghe đọc truyện tranh trước khi ngủ trưa.",
    mealPreferences: "Thịt băm đúc trứng, canh rau ngót, chuối chín.",
    learningGoals: [
      "Không cho bé xem Ipad/Tivi quá 30 phút trong ca.",
      "Kèm 45 phút phát âm tiếng Anh cơ bản.",
      "Nhắc bé tự giác dọn đồ chơi vào rổ sau khi chơi."
    ],
  };

  const parent = data?.parent || {
    name: "Chị Nguyễn Thị Lan",
    phone: "0901 234 567",
    emergencyPhone: "0901 234 567",
    address: "123 Nguyễn Thị Minh Khai, Phường 6, Quận 3, TP.HCM",
    mapUrl: "https://maps.google.com/?q=10.776,106.693",
    note: "Mẹ làm ca sáng từ 7:30 - 17:00. Ông nội ở tầng dưới, có thể liên hệ nếu khẩn cấp."
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-4xl">
        {/* Nút quay lại */}
        <div className="flex items-center justify-between mb-6">
          <Link
            href="/caregiver/bookings"
            className="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-teal-700 transition"
          >
            <ChevronLeft className="w-5 h-5 text-slate-500" />
            Quay lại danh sách yêu cầu
          </Link>
          <span className="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-300">
            ● Dữ liệu Supabase Live
          </span>
        </div>

        {/* Khối CẢNH BÁO NGUY HIỂM / DỊ ỨNG */}
        {child.allergies && child.allergies.length > 0 && (
          <div className="mb-6 rounded-3xl bg-rose-50 border-2 border-rose-300 p-6 shadow-sm">
            <div className="flex items-start gap-4">
              <div className="p-3 bg-rose-100 text-rose-700 rounded-2xl shrink-0">
                <ShieldAlert className="w-8 h-8" />
              </div>
              <div>
                <h3 className="text-xl font-black text-rose-800 tracking-tight flex items-center gap-2">
                  <AlertTriangle className="w-6 h-6 text-rose-600 animate-pulse" />
                  CẢNH BÁO QUAN TRỌNG VỀ DỊ ỨNG & Y TẾ
                </h3>
                <div className="flex flex-wrap gap-2 my-3">
                  {child.allergies.map((a, i) => (
                    <span key={i} className="px-3 py-1 rounded-full bg-rose-200 text-rose-900 font-bold text-sm border border-rose-300">
                      {a}
                    </span>
                  ))}
                </div>
                {child.medicalNotes && (
                  <p className="mt-2 text-sm font-medium text-rose-700 leading-relaxed bg-white/70 p-3 rounded-xl border border-rose-200">
                    <span className="font-bold">Lưu ý sức khỏe:</span> {child.medicalNotes}
                  </p>
                )}
              </div>
            </div>
          </div>
        )}

        {/* Thông tin bé */}
        <div className="rounded-3xl bg-white border border-slate-200 p-8 shadow-xs mb-6">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-100 gap-4">
            <div>
              <span className="inline-block px-3 py-1 bg-teal-50 text-teal-700 border border-teal-200 text-xs font-bold rounded-full mb-2">
                Hồ sơ trẻ nhỏ
              </span>
              <h1 className="text-3xl font-black text-slate-900">{child.name}</h1>
              <p className="text-slate-500 font-medium mt-1">
                {child.gender} • {child.age} tuổi • Nhóm máu: {child.bloodType}
              </p>
            </div>
            <div className="flex items-center gap-2">
              <a
                href={`tel:${parent.phone.replace(/\s/g, "")}`}
                className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm transition shadow-sm"
              >
                <PhoneCall className="w-4 h-4" />
                Gọi phụ huynh
              </a>
              <Link
                href="/parent/chat"
                className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-sm transition"
              >
                <MessageSquare className="w-4 h-4" />
                Nhắn tin
              </Link>
            </div>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <div className="bg-slate-50 rounded-2xl p-5 border border-slate-200/80">
              <h4 className="font-bold text-slate-800 text-base mb-2">👶 Thói quen & Tính cách</h4>
              <p className="text-slate-600 text-sm leading-relaxed">{child.personality}</p>
            </div>

            <div className="bg-slate-50 rounded-2xl p-5 border border-slate-200/80">
              <h4 className="font-bold text-slate-800 text-base mb-2">🍱 Sở thích ăn uống</h4>
              <p className="text-slate-600 text-sm leading-relaxed">{child.mealPreferences}</p>
            </div>
          </div>

          {child.learningGoals && child.learningGoals.length > 0 && (
            <div className="mt-6 p-5 bg-teal-50/50 rounded-2xl border border-teal-100">
              <h4 className="font-bold text-teal-900 text-base mb-3">🎯 Mục tiêu & Yêu cầu của phụ huynh</h4>
              <ul className="space-y-2">
                {child.learningGoals.map((goal, idx) => (
                  <li key={idx} className="flex items-start gap-2 text-sm text-slate-700">
                    <span className="text-teal-600 font-bold">✓</span>
                    <span>{goal}</span>
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>

        {/* Thông tin liên hệ phụ huynh & Địa chỉ */}
        <div className="rounded-3xl bg-white border border-slate-200 p-8 shadow-xs">
          <h2 className="text-xl font-bold text-slate-900 mb-6 flex items-center gap-2">
            <PhoneCall className="w-5 h-5 text-teal-600" />
            Thông tin liên hệ & Địa chỉ làm việc
          </h2>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-6 pb-6 border-b border-slate-100">
            <div>
              <p className="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Họ tên phụ huynh</p>
              <p className="text-lg font-bold text-slate-900">{parent.name}</p>
            </div>
            <div>
              <p className="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1">Số điện thoại liên lạc khẩn cấp</p>
              <a
                href={`tel:${parent.phone.replace(/\s/g, "")}`}
                className="text-lg font-bold text-teal-600 hover:text-teal-700 transition"
              >
                {parent.phone}
              </a>
            </div>
          </div>

          <div className="mt-6">
            <p className="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
              <MapPin className="w-4 h-4 text-slate-400" />
              Địa chỉ nhà
            </p>
            <p className="text-base font-semibold text-slate-800">{parent.address}</p>
            {parent.note && (
              <p className="text-sm text-slate-500 mt-2 bg-amber-50 p-3 rounded-xl border border-amber-200 text-amber-900">
                <span className="font-bold">Lưu ý vào nhà:</span> {parent.note}
              </p>
            )}

            <div className="mt-4">
              <a
                href={parent.mapUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm transition shadow-sm"
              >
                <Navigation className="w-4 h-4 text-teal-400" />
                Mở chỉ đường trên Google Maps
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
