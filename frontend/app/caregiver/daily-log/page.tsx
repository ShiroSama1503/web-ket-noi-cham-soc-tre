"use client";

import { useState, useEffect } from "react";
import { getDailyLogs, createDailyLog, DailyLogEntry } from "@/lib/api";

interface LogEntry {
  id: string;
  time: string;
  tag: string;
  tagIcon: string;
  description: string;
  imageUrl?: string;
  sentAt?: string;
}

const QUICK_TAGS = [
  { label: "Bữa ăn", icon: "🍱" },
  { label: "Học tập", icon: "📚" },
  { label: "Vận động ngoài trời", icon: "🏃" },
  { label: "Ngủ trưa", icon: "😴" },
  { label: "Vệ sinh", icon: "🛁" },
  { label: "Vui chơi", icon: "🎨" },
];

const mockEntries: LogEntry[] = [
  {
    id: "e1",
    time: "08:30",
    tag: "Bắt đầu ca",
    tagIcon: "🏠",
    description: "Đã đến nơi và bắt đầu ca làm. Bé Minh Anh đang vui vẻ, khoẻ mạnh.",
    sentAt: "08:31",
  },
  {
    id: "e2",
    time: "10:00",
    tag: "Học tập",
    tagIcon: "📚",
    description: "Bé hoàn thành bài tập toán và đọc 1 bài tiếng Anh. Bé rất tập trung!",
    sentAt: "10:02",
  },
  {
    id: "e3",
    time: "11:45",
    tag: "Bữa ăn",
    tagIcon: "🍱",
    description: "Giờ ăn trưa. Bé ăn hết khẩu phần cơm và canh rau. Không dùng đậu phộng.",
    sentAt: "11:47",
  },
  {
    id: "e4",
    time: "12:30",
    tag: "Ngủ trưa",
    tagIcon: "😴",
    description: "Bé đã bắt đầu ngủ trưa sau khi uống sữa.",
    sentAt: "12:31",
  },
];

export default function CaregiverDailyLogPage() {
  const [entries, setEntries] = useState<LogEntry[]>(mockEntries);
  useEffect(() => {
    let isMounted = true;
    async function fetchLogs() {
      try {
        const dbLogs = await getDailyLogs(1);
        if (isMounted && dbLogs && dbLogs.length > 0) {
          const mapped: LogEntry[] = dbLogs.map((l: DailyLogEntry) => {
            const timeStr = l.thoi_diem ? new Date(l.thoi_diem).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" }) : "08:00";
            return {
              id: "l" + l.id,
              time: timeStr,
              tag: l.loai_nhat_ky || "Cập nhật",
              tagIcon: l.loai_nhat_ky === "AN_UONG" ? "🍱" : (l.loai_nhat_ky === "HOC_TAP" ? "🎨" : "📝"),
              description: l.noi_dung,
              sentAt: timeStr,
            };
          });
          setEntries(mapped);
        }
      } catch (err) {
        console.warn("Could not load daily logs from DB:", err);
      }
    }
    fetchLogs();
    return () => {
      isMounted = false;
    };
  }, []);

  const [selectedTag, setSelectedTag] = useState<string>("");
  const [description, setDescription] = useState<string>("");
  const [isSending, setIsSending] = useState(false);
  const [sentSuccess, setSentSuccess] = useState(false);
  const [activeShift] = useState(true);

  // 1. Giữ lại biến now trong State để dòng 222 không bị lỗi thiếu biến
  const [now, setNow] = useState<Date | null>(null);

  useEffect(() => {
    // Chỉ chạy ở phía Client sau khi render xong -> hết lỗi Next.js
    const timer = setTimeout(() => {
      setNow(new Date());
    }, 0);

    // Cập nhật lại mỗi phút để mốc giờ "Hiện tại" luôn chạy đúng theo đồng hồ máy
    const interval = setInterval(() => {
      setNow(new Date());
    }, 60000);

    return () => {
      clearTimeout(timer);
      clearInterval(interval);
    };
  }, []);

  // 2. Tạo chuỗi giờ hiện tại từ state `now`
  const currentTime = now
    ? `${String(now.getHours()).padStart(2, "0")}:${String(now.getMinutes()).padStart(2, "0")}`
    : "--:--";

  const handleSendLog = async () => {
    if (!selectedTag || !description.trim()) return;
    setIsSending(true);

    try {
      await createDailyLog({
        don_dat_lich_id: 1,
        loai_nhat_ky: selectedTag,
        noi_dung: description.trim(),
      });
    } catch (err) {
      console.warn("Could not send daily log to DB:", err);
    }

    // Lấy chính xác thời điểm người dùng bấm nút gửi
    const submitDate = new Date();
    const sendTime = `${String(submitDate.getHours()).padStart(2, "0")}:${String(submitDate.getMinutes()).padStart(2, "0")}`;

    const newEntry: LogEntry = {
      id: `e${Date.now()}`,
      time: sendTime,
      tag: selectedTag,
      tagIcon: QUICK_TAGS.find((t) => t.label === selectedTag)?.icon || "📝",
      description: description.trim(),
      sentAt: sendTime,
    };

    setEntries((prev) => [...prev, newEntry]);
    setDescription("");
    setSelectedTag("");
    setIsSending(false);
    setSentSuccess(true);
    setTimeout(() => setSentSuccess(false), 3000);
  };

  return (
    <div className="animate-fade-in-up">
      {/* Success Banner */}
      {sentSuccess && (
        <div className="mb-6 p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center gap-3 text-green-800 font-semibold text-base">
          <svg className="w-6 h-6 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
          </svg>
          Đã gửi nhật ký cho phụ huynh — họ sẽ nhận thông báo ngay!
        </div>
      )}

      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
          <h1 className="text-3xl font-bold text-slate-900">Nhật Ký Ca Làm</h1>
          <p className="text-slate-500 mt-1">Cập nhật hoạt động của bé để phụ huynh an tâm</p>
        </div>
        {activeShift && (
          <div className="flex items-center gap-2 px-4 py-2 bg-green-50 border border-green-200 rounded-2xl text-green-700 font-semibold text-sm">
            <span className="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
            Đang trong ca — Bé Minh Anh
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-5 gap-8">
        {/* Input Panel */}
        <div className="lg:col-span-2">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sticky top-24">
            <h2 className="text-lg font-bold text-slate-900 mb-5">Thêm nhật ký mới</h2>

            {/* Photo Upload */}
            <div className="mb-5">
              <button
                id="upload-photo-btn"
                className="w-full h-20 rounded-2xl border-2 border-dashed border-teal-300 bg-teal-50 hover:bg-teal-100 text-teal-700 font-semibold text-base transition-all flex flex-col items-center justify-center gap-1"
              >
                <svg className="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Chụp ảnh & Tải lên
              </button>
            </div>

            {/* Quick Tags */}
            <div className="mb-4">
              <label className="block text-base font-semibold text-slate-800 mb-3">
                Chọn hoạt động
              </label>
              <div className="grid grid-cols-2 gap-2">
                {QUICK_TAGS.map((tag) => (
                  <button
                    key={tag.label}
                    id={`tag-${tag.label}`}
                    onClick={() => setSelectedTag(tag.label === selectedTag ? "" : tag.label)}
                    className={`h-12 px-3 rounded-xl border-2 text-sm font-semibold flex items-center gap-2 transition-all ${selectedTag === tag.label
                      ? "border-teal-500 bg-teal-50 text-teal-700"
                      : "border-slate-200 bg-white text-slate-600 hover:border-teal-200 hover:bg-teal-50"
                      }`}
                  >
                    <span>{tag.icon}</span>
                    {tag.label}
                  </button>
                ))}
              </div>
            </div>

            {/* Description */}
            <div className="mb-5">
              <label className="block text-base font-semibold text-slate-800 mb-2">
                Mô tả ngắn (1-2 câu)
              </label>
              <textarea
                id="log-description"
                rows={3}
                value={description}
                onChange={(e) => setDescription(e.target.value)}
                placeholder="Ví dụ: Bé ăn hết khẩu phần cơm và uống sữa..."
                className="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-teal-600 focus:outline-none text-base text-slate-800 placeholder-slate-400 resize-none"
              />
            </div>

            {/* Send Button */}
            <button
              id="send-log-btn"
              onClick={handleSendLog}
              disabled={!selectedTag || !description.trim() || isSending}
              className="w-full h-14 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-lg shadow-sm transition-all disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              {isSending ? (
                <>
                  <svg className="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                  </svg>
                  Đang gửi...
                </>
              ) : (
                <>
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                  </svg>
                  Gửi nhật ký cho phụ huynh
                </>
              )}
            </button>

            {/* Emergency Button */}
            <div className="mt-4 pt-4 border-t border-slate-100">
              <button
                id="emergency-btn"
                className="w-full h-12 rounded-xl border-2 border-rose-400 text-rose-600 font-semibold hover:bg-rose-50 transition-all flex items-center justify-center gap-2"
              >
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                </svg>
                Gọi phụ huynh khẩn cấp
              </button>
            </div>
          </div>
        </div>

        {/* Timeline Panel */}
        <div className="lg:col-span-3">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <h2 className="text-lg font-bold text-slate-900 mb-6">
              Nhật ký hôm nay — {now?.toLocaleDateString("vi-VN", { weekday: "long", day: "numeric", month: "numeric" })}
            </h2>

            {entries.length === 0 ? (
              <div className="text-center py-12">
                <div className="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                  <svg className="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                  </svg>
                </div>
                <p className="text-slate-500">Chưa có nhật ký nào hôm nay. Bắt đầu cập nhật ngay!</p>
              </div>
            ) : (
              <div className="relative">
                {/* Timeline line */}
                <div className="absolute left-6 top-0 bottom-0 w-0.5 bg-slate-200"></div>
                <div className="space-y-6">
                  {entries.map((entry, idx) => (
                    <div key={entry.id} className="relative flex gap-4 pl-14 animate-fade-in-up" style={{ animationDelay: `${idx * 0.05}s` }}>
                      {/* Timeline dot */}
                      <div className="absolute left-3.5 w-5 h-5 rounded-full bg-teal-600 border-2 border-white shadow-sm flex items-center justify-center text-xs">
                        {entry.tagIcon}
                      </div>

                      <div className="flex-1 bg-slate-50 rounded-2xl border border-slate-100 p-4 hover:border-teal-200 transition-colors">
                        <div className="flex items-start justify-between gap-2 mb-2">
                          <div className="flex items-center gap-2">
                            <span className="text-2xl font-bold text-teal-600">{entry.time}</span>
                            <span className="px-2.5 py-0.5 bg-teal-50 text-teal-700 border border-teal-200 rounded-full text-xs font-semibold">
                              {entry.tag}
                            </span>
                          </div>
                          {entry.sentAt && (
                            <span className="text-xs text-slate-400 shrink-0">
                              Đã gửi lúc {entry.sentAt}
                              <svg className="inline-block w-3 h-3 ml-1 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fillRule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clipRule="evenodd" />
                              </svg>
                            </span>
                          )}
                        </div>
                        <p className="text-base text-slate-700 leading-relaxed">{entry.description}</p>
                        {entry.imageUrl && (
                          <img
                            src={entry.imageUrl}
                            alt="Ảnh nhật ký"
                            className="mt-3 w-full max-h-48 object-cover rounded-xl border border-slate-200"
                          />
                        )}
                      </div>
                    </div>
                  ))}
                  {/* Current Time Indicator */}
                  <div className="relative flex gap-4 pl-14">
                    <div className="absolute left-3 w-6 h-6 rounded-full bg-orange-400 border-2 border-white shadow-md animate-pulse-soft flex items-center justify-center">
                      <div className="w-2 h-2 rounded-full bg-white"></div>
                    </div>
                    <div className="flex items-center gap-2 text-sm text-orange-600 font-semibold">
                      <span>{currentTime}</span>
                      <span className="text-slate-400 font-normal">— Hiện tại</span>
                    </div>
                  </div>
                </div>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
