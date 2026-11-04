"use client";

import { useState, useEffect } from "react";
import { getDailyLogs } from "@/lib/api";
import Link from "next/link";
import {
  Camera,
  Calendar,
  Eye,
  X,
  MessageSquare
} from "lucide-react";

interface LogEntry {
  id: number;
  time: string;
  category: "CHECKIN" | "HOC_TAP" | "AN_UONG" | "NGU_TRUA" | "VAN_DONG" | "CHECKOUT";
  categoryLabel: string;
  title: string;
  description: string;
  imageUrl?: string;
  imageEmoji: string;
  noteBadge?: string;
  caregiver: string;
}

// Nhãn hiển thị cho cột nhat_ky_ca_lam.loai_nhat_ky.
const LOG_TYPE_LABELS: Record<string, string> = {
  BAT_DAU_CA: "Bắt đầu ca",
  CAP_NHAT: "Cập nhật",
  AN_UONG: "Bữa ăn",
  HOC_TAP: "Học tập",
  SUC_KHOE: "Sức khỏe",
  KET_THUC_CA: "Kết thúc ca",
  KHAC: "Khác",
};

export default function DailyLogTimelinePage() {
  const [selectedDate, setSelectedDate] = useState("");
  const [previewImage, setPreviewImage] = useState<string | null>(null);
  const [dbLogs, setDbLogs] = useState<LogEntry[]>([]);

  useEffect(() => {
    let isMounted = true;
    getDailyLogs().then((live) => {
      if (isMounted && live && live.length > 0) {
        const mapped: LogEntry[] = live.map((l) => {
          const timeStr = l.thoi_diem ? new Date(l.thoi_diem).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" }) : "08:00";
          return {
            id: l.id,
            time: timeStr,
            category: (l.loai_nhat_ky === "AN_UONG" ? "AN_UONG" : (l.loai_nhat_ky === "HOC_TAP" ? "HOC_TAP" : "CHECKIN")),
            categoryLabel: LOG_TYPE_LABELS[l.loai_nhat_ky] ?? "Cập nhật",
            title: l.loai_nhat_ky === "AN_UONG" ? "Bữa ăn của bé" : (l.loai_nhat_ky === "HOC_TAP" ? "Hoạt động học tập & vui chơi" : "Cập nhật ca làm"),
            description: l.noi_dung,
            imageEmoji: l.loai_nhat_ky === "AN_UONG" ? "🍲" : (l.loai_nhat_ky === "HOC_TAP" ? "📚" : "🏠"),
            noteBadge: "Đã xác nhận",
            caregiver: l.nguoi_gui || "Chưa cập nhật"
          };
        });
        setDbLogs(mapped);
      }
    }).catch((err) => {
      console.warn("Could not load parent daily logs:", err);
    });
    return () => { isMounted = false; };
  }, []);

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-4xl">
        {/* Header với nút gọi khẩn cấp nổi bật */}
        <div className="pb-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
              <Camera className="w-3.5 h-3.5 text-teal-600" />
              Cập nhật trực tiếp thời gian thực
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Nhật Ký Chăm Bé Hôm Nay
            </h1>
            <p className="mt-1 text-base text-slate-600">
              Nhật ký sẽ hiển thị khi có ca làm và dữ liệu từ hệ thống.
            </p>
          </div>

          <div className="flex items-center gap-3">
            <Link
              href="/parent/chat"
              className="h-12 px-5 rounded-xl border-2 border-teal-600 text-teal-700 font-bold text-sm hover:bg-teal-50 transition flex items-center gap-2"
            >
              <MessageSquare className="w-4 h-4" />
              Chat với bảo mẫu
            </Link>
          </div>
        </div>

        {/* Thanh chọn ngày & Trạng thái hiện tại */}
        <div className="mt-6 rounded-2xl bg-white p-4 border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <Calendar className="w-5 h-5 text-teal-600" />
            <span className="text-sm font-semibold text-slate-700">Chọn ngày theo dõi:</span>
            <input
              type="date"
              value={selectedDate}
              onChange={(e) => setSelectedDate(e.target.value)}
              className="h-10 px-3 rounded-lg border border-slate-300 text-sm font-medium focus:border-teal-600"
            />
          </div>

          <div className="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
            <span className="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping" />
            Chưa có ca làm đang diễn ra
          </div>
        </div>

        {/* Timeline dọc với mốc giờ to rõ chuẩn tài liệu M1.5 */}
        <div className="mt-8 relative pl-6 sm:pl-8 border-l-2 border-teal-300 space-y-8">
          {dbLogs.length > 0 ? dbLogs.map((log) => (
            <div key={log.id} className="relative group">
              {/* Điểm tròn mốc giờ trên đường kẻ timeline */}
              <div className="absolute -left-[35px] sm:-left-[43px] top-1.5 w-6 h-6 rounded-full bg-teal-600 border-4 border-white shadow-sm flex items-center justify-center text-white text-[10px] font-bold">
                ✓
              </div>

              {/* Thẻ nội dung mốc thời gian */}
              <div className="rounded-3xl bg-white p-6 sm:p-7 border border-slate-200 shadow-xs hover:shadow-md transition">
                <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                  <div className="flex items-center gap-3">
                    <span className="text-2xl font-black text-teal-700 font-mono">
                      {log.time}
                    </span>
                    <span className="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold">
                      {log.categoryLabel}
                    </span>
                  </div>

                  {log.noteBadge && (
                    <span className="px-3 py-1 rounded-full bg-teal-50 text-teal-800 text-xs font-bold border border-teal-200">
                      {log.noteBadge}
                    </span>
                  )}
                </div>

                <div className="mt-4 flex flex-col sm:flex-row gap-5">
                  {/* Khung ảnh hoạt động chụp từ điện thoại */}
                  <div
                    onClick={() => setPreviewImage(log.title)}
                    className="w-full sm:w-44 h-36 rounded-2xl bg-slate-100 border-2 border-slate-200 flex flex-col items-center justify-center text-5xl cursor-pointer hover:border-teal-400 hover:scale-[1.02] transition shrink-0 group/img relative overflow-hidden"
                  >
                    <span>{log.imageEmoji}</span>
                    <span className="absolute bottom-2 text-[11px] font-bold text-slate-600 bg-white/90 px-2 py-0.5 rounded-md flex items-center gap-1">
                      <Eye className="w-3 h-3 text-teal-600" /> Bấm xem ảnh
                    </span>
                  </div>

                  <div className="flex-1 space-y-2">
                    <h3 className="text-lg font-bold text-slate-900 leading-snug">
                      {log.title}
                    </h3>
                    <p className="text-base text-slate-700 leading-relaxed font-normal">
                      {log.description}
                    </p>
                    <span className="text-xs text-slate-400 block pt-1">
                      Người cập nhật: <strong className="text-slate-600">{log.caregiver}</strong>
                    </span>
                  </div>
                </div>
              </div>
            </div>
          )) : (
            <p className="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
              Chưa có nhật ký cho ngày đã chọn.
            </p>
          )}
        </div>

        {/* Modal xem ảnh lớn */}
        {previewImage && (
          <div className="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="relative max-w-lg w-full bg-white rounded-3xl p-6 shadow-2xl text-center space-y-4">
              <div className="flex justify-between items-center pb-2 border-b border-slate-100">
                <span className="text-base font-bold text-slate-800">
                  Ảnh chụp từ ca làm
                </span>
                <button
                  type="button"
                  aria-label="Đóng cửa sổ ảnh"
                  onClick={() => setPreviewImage(null)}
                  className="p-1 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600"
                >
                  <X className="w-6 h-6" />
                </button>
              </div>

              <div className="w-full h-72 rounded-2xl bg-teal-50 border border-teal-200 flex flex-col items-center justify-center text-7xl">
                <span>📸</span>
                <span className="text-sm font-semibold text-teal-800 mt-3 px-4">
                  {previewImage}
                </span>
              </div>

              <button
                onClick={() => setPreviewImage(null)}
                className="w-full h-12 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-sm transition"
              >
                Đóng
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
