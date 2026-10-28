"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Camera,
  Upload,
  CheckCircle2,
  Clock,
  Send,
  Baby,
  Smile,
  Check,
  Image as ImageIcon,
  AlertCircle
} from "lucide-react";

type QuickTag = "AN_UONG" | "HOC_TAP" | "NGOAI_TROI" | "NGU_TRUA" | "VE_SINH";

interface SubmittedLog {
  id: number;
  time: string;
  tagLabel: string;
  emoji: string;
  description: string;
  hasPhoto: boolean;
}

export default function CaregiverDailyLogUpdatePage() {
  const [selectedTag, setSelectedTag] = useState<QuickTag>("AN_UONG");
  const [description, setDescription] = useState("");
  const [photoUploaded, setPhotoUploaded] = useState(false);
  const [showSuccessToast, setShowSuccessToast] = useState(false);

  const [recentLogs, setRecentLogs] = useState<SubmittedLog[]>([
    {
      id: 1,
      time: "08:30",
      tagLabel: "Bắt đầu ca làm",
      emoji: "🏠",
      description: "Cô đã có mặt tại nhà và đón bé Bắp vào bàn học.",
      hasPhoto: true
    },
    {
      id: 2,
      time: "10:00",
      tagLabel: "Học tập",
      emoji: "📚",
      description: "Bé hoàn thành 2 trang toán tư duy & 10 từ vựng tiếng Anh.",
      hasPhoto: true
    }
  ]);

  const tags = [
    { id: "AN_UONG" as QuickTag, label: "Bữa ăn", emoji: "🍲" },
    { id: "HOC_TAP" as QuickTag, label: "Học tập", emoji: "📚" },
    { id: "NGOAI_TROI" as QuickTag, label: "Vận động ngoài trời", emoji: "⚽" },
    { id: "NGU_TRUA" as QuickTag, label: "Ngủ trưa", emoji: "🛏️" },
    { id: "VE_SINH" as QuickTag, label: "Vệ sinh cá nhân", emoji: "🛁" }
  ];

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!description.trim()) {
      alert("Vui lòng nhập 1-2 câu miêu tả ngắn về hoạt động của bé.");
      return;
    }

    const currentTagObj = tags.find((t) => t.id === selectedTag);
    const newLog: SubmittedLog = {
      id: Date.now(),
      time: new Date().toLocaleTimeString("vi-VN", {
        hour: "2-digit",
        minute: "2-digit"
      }),
      tagLabel: currentTagObj ? currentTagObj.label : "Hoạt động",
      emoji: currentTagObj ? currentTagObj.emoji : "📝",
      description: description.trim(),
      hasPhoto: photoUploaded
    };

    setRecentLogs([newLog, ...recentLogs]);
    setDescription("");
    setPhotoUploaded(false);

    setShowSuccessToast(true);
    setTimeout(() => setShowSuccessToast(false), 3500);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-2xl">
        {/* Toast thông báo gửi thành công */}
        {showSuccessToast && (
          <div className="mb-6 rounded-2xl bg-teal-600 p-4 text-white shadow-md flex items-center justify-between animate-in fade-in slide-in-from-top-4">
            <div className="flex items-center gap-3">
              <CheckCircle2 className="w-6 h-6 text-white shrink-0" />
              <span className="font-semibold text-base">
                Nhật ký đã được gửi tức thì đến ứng dụng của Phụ huynh!
              </span>
            </div>
          </div>
        )}

        {/* Tiêu đề & Thông tin bé đang chăm */}
        <div className="pb-6 border-b border-slate-200">
          <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
            <Camera className="w-3.5 h-3.5 text-teal-600" />
            Cập nhật nhật ký ca làm (Daily Log)
          </div>
          <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
            Gửi Cập Nhật Hoạt Động Cho Phụ Huynh
          </h1>
          <p className="mt-1 text-base text-slate-600">
            Ca làm hiện tại: <strong className="text-slate-900">Bé Bắp (5 tuổi)</strong> • Nhà chị Hạnh (Thảo Điền).
          </p>
        </div>

        {/* Form cập nhật tối giản thao tác nhanh */}
        <form
          onSubmit={handleSubmit}
          className="mt-6 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-6"
        >
          {/* NÚT CHỤP ẢNH & TẢI LÊN TRUNG TÂM */}
          <div>
            <label className="block text-sm font-bold text-slate-800 mb-2">
              1. Chụp ảnh hoạt động thực tế <span className="text-rose-500">*</span>
            </label>
            <div
              onClick={() => setPhotoUploaded(!photoUploaded)}
              className={`h-48 rounded-2xl border-2 border-dashed flex flex-col items-center justify-center p-4 cursor-pointer transition select-none ${
                photoUploaded
                  ? "bg-teal-50 border-teal-500 text-teal-800"
                  : "bg-slate-50 border-slate-300 hover:border-teal-400 text-slate-600"
              }`}
            >
              {photoUploaded ? (
                <>
                  <CheckCircle2 className="w-12 h-12 text-teal-600 mb-2" />
                  <span className="font-bold text-base">Đã chụp / tải ảnh thành công!</span>
                  <span className="text-xs text-slate-500 mt-1">
                    anh_hoat_dong_live.jpg (Bấm để chụp lại ảnh khác)
                  </span>
                </>
              ) : (
                <>
                  <div className="w-14 h-14 rounded-full bg-teal-100 flex items-center justify-center text-teal-700 mb-3 shadow-xs">
                    <Camera className="w-7 h-7" />
                  </div>
                  <span className="font-bold text-base text-slate-800">
                    Bấm để Chụp ảnh hoặc Chọn từ Thư viện
                  </span>
                  <span className="text-xs text-slate-400 mt-1">
                    Gợi ý: Ảnh chụp bài tập, bữa ăn, hoặc bé đang vui chơi
                  </span>
                </>
              )}
            </div>
          </div>

          {/* CÁC NÚT GÁN NHÃN HOẠT ĐỘNG NHANH (QUICK TAGS) */}
          <div>
            <label className="block text-sm font-bold text-slate-800 mb-2">
              2. Chọn loại hoạt động:
            </label>
            <div className="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
              {tags.map((tag) => {
                const isSelected = selectedTag === tag.id;
                return (
                  <button
                    key={tag.id}
                    type="button"
                    onClick={() => setSelectedTag(tag.id)}
                    className={`h-12 px-3 rounded-xl text-sm font-bold transition flex items-center justify-center gap-2 ${
                      isSelected
                        ? "bg-teal-600 text-white shadow-xs"
                        : "bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200"
                    }`}
                  >
                    <span>{tag.emoji}</span>
                    <span>{tag.label}</span>
                  </button>
                );
              })}
            </div>
          </div>

          {/* Ô NHẬP NGẮN GỌN 1-2 CÂU MIÊU TẢ */}
          <div>
            <label className="block text-sm font-bold text-slate-800 mb-2">
              3. Ghi chú ngắn gọn cho phụ huynh (1-2 câu):
            </label>
            <textarea
              rows={3}
              required
              placeholder="Ví dụ: Bé vừa ăn hết bát cháo tôm bí đỏ rất ngoan, không bị trớ và đang chuẩn bị rửa tay đi ngủ trưa..."
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              className="w-full p-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base leading-relaxed"
            />
          </div>

          {/* NÚT GỬI NHẬT KÝ ĐẠT CHUẨN h-14 TO BẢN */}
          <button
            type="submit"
            className="w-full h-14 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-lg shadow-md hover:shadow-lg transition flex items-center justify-center gap-2"
          >
            <Send className="w-5 h-5" />
            Gửi Nhật Ký Cho Phụ Huynh Ngay
          </button>
        </form>

        {/* CÁC MỐC NHẬT KÝ ĐÃ GỬI TRONG NGÀY */}
        <div className="mt-10 space-y-4">
          <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
            <Clock className="w-5 h-5 text-teal-600" />
            Nhật ký đã gửi hôm nay ({recentLogs.length})
          </h2>

          <div className="space-y-3">
            {recentLogs.map((log) => (
              <div
                key={log.id}
                className="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs flex items-start gap-4"
              >
                <div className="w-12 h-12 rounded-xl bg-teal-50 border border-teal-200 flex items-center justify-center text-2xl shrink-0">
                  {log.emoji}
                </div>
                <div className="flex-1">
                  <div className="flex items-center justify-between">
                    <span className="font-bold text-sm text-slate-900">
                      {log.tagLabel}
                    </span>
                    <span className="text-xs text-slate-400 font-mono">
                      {log.time}
                    </span>
                  </div>
                  <p className="text-sm text-slate-700 mt-1 leading-relaxed">
                    {log.description}
                  </p>
                  {log.hasPhoto && (
                    <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-teal-700 mt-2 bg-teal-50 px-2 py-0.5 rounded">
                      📷 Có đính kèm ảnh chụp thực tế
                    </span>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}

