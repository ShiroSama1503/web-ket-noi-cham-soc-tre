"use client";

import { useState, useEffect } from "react";
import Image from "next/image";
import { getBookings, getDailyLogs, createDailyLog, DailyLogEntry } from "@/lib/api";

interface LogEntry {
  id: string;
  time: string;
  tag: string;
  tagIcon: string;
  description: string;
  imageUrl?: string;
  sentAt?: string;
}

interface ShiftBooking {
  id: number;
  trang_thai: string;
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
  ten_tre?: string | null;
  ten_phu_huynh?: string | null;
}

// Giá trị phải khớp CHECK constraint của cột nhat_ky_ca_lam.loai_nhat_ky.
const QUICK_TAGS = [
  { value: "BAT_DAU_CA", label: "Bắt đầu ca", icon: "🟢" },
  { value: "AN_UONG", label: "Bữa ăn", icon: "🍱" },
  { value: "HOC_TAP", label: "Học tập", icon: "📚" },
  { value: "SUC_KHOE", label: "Sức khỏe", icon: "🩺" },
  { value: "CAP_NHAT", label: "Cập nhật", icon: "📝" },
  { value: "KHAC", label: "Khác", icon: "🎨" },
  { value: "KET_THUC_CA", label: "Kết thúc ca", icon: "🏁" },
] as const;

// Trạng thái cho phép ghi nhật ký (khớp với kiểm tra ở backend).
const LOGGABLE_STATUSES = ["ACCEPTED", "CONFIRMED", "IN_PROGRESS"];

function findTag(value: string) {
  return QUICK_TAGS.find((tag) => tag.value === value);
}

function formatTime(value: string) {
  return new Date(value).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" });
}

function toLogEntry(log: DailyLogEntry): LogEntry {
  const time = log.thoi_diem ? formatTime(log.thoi_diem) : "--:--";
  const tag = findTag(log.loai_nhat_ky);
  return {
    id: `l${log.id}`,
    time,
    tag: tag?.label ?? log.loai_nhat_ky,
    tagIcon: tag?.icon ?? "📝",
    description: log.noi_dung,
    sentAt: time,
  };
}

function describeShift(booking: ShiftBooking) {
  const start = new Date(booking.thoi_gian_bat_dau);
  const date = start.toLocaleDateString("vi-VN", { weekday: "short", day: "2-digit", month: "2-digit" });
  return `#${booking.id} · ${booking.ten_tre ?? "Bé"} · ${date} ${formatTime(booking.thoi_gian_bat_dau)}–${formatTime(booking.thoi_gian_ket_thuc)}`;
}

export default function CaregiverDailyLogPage() {
  // Nhật ký của mọi ca (tải một lần), lọc theo ca đang chọn khi hiển thị.
  const [allLogs, setAllLogs] = useState<DailyLogEntry[]>([]);
  const [shifts, setShifts] = useState<ShiftBooking[]>([]);
  const [activeBookingId, setActiveBookingId] = useState<number | null>(null);
  const [loadingShifts, setLoadingShifts] = useState(true);

  // Tải SONG SONG danh sách ca và nhật ký (trước đây phải đợi danh sách ca xong
  // mới tải nhật ký, mất gấp đôi thời gian). Mặc định chọn ca đang diễn ra hoặc
  // ca sắp tới gần nhất.
  useEffect(() => {
    let isMounted = true;
    const logsRequest = getDailyLogs()
      .then((logs) => {
        if (isMounted) setAllLogs(logs);
      })
      .catch((err) => console.warn("Could not load daily logs:", err));
    const bookingsRequest = getBookings()
      .then((bookings: ShiftBooking[]) => {
        if (!isMounted) return;
        const nowMs = Date.now();
        const eligible = bookings
          .filter((b) => LOGGABLE_STATUSES.includes(b.trang_thai))
          .filter((b) => new Date(b.thoi_gian_ket_thuc).getTime() >= nowMs - 24 * 60 * 60 * 1000)
          .sort((a, b) => new Date(a.thoi_gian_bat_dau).getTime() - new Date(b.thoi_gian_bat_dau).getTime());
        setShifts(eligible);
        const current = eligible.find(
          (b) =>
            new Date(b.thoi_gian_bat_dau).getTime() <= nowMs &&
            new Date(b.thoi_gian_ket_thuc).getTime() >= nowMs,
        );
        setActiveBookingId((current ?? eligible[0])?.id ?? null);
      });
    Promise.allSettled([logsRequest, bookingsRequest]).then(() => {
      if (isMounted) setLoadingShifts(false);
    });
    return () => {
      isMounted = false;
    };
  }, []);

  const entries: LogEntry[] = allLogs
    .filter((log) => Number(log.don_dat_lich_id) === activeBookingId)
    .map(toLogEntry);

  const [selectedTag, setSelectedTag] = useState<string>("");
  const [description, setDescription] = useState<string>("");
  const [isSending, setIsSending] = useState(false);
  const [sentSuccess, setSentSuccess] = useState(false);
  const [sendError, setSendError] = useState<string | null>(null);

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

  const activeShift = shifts.find((b) => b.id === activeBookingId);
  const isInShift = Boolean(
    activeShift &&
      now &&
      new Date(activeShift.thoi_gian_bat_dau) <= now &&
      new Date(activeShift.thoi_gian_ket_thuc) >= now,
  );

  const handleSendLog = async () => {
    if (!selectedTag || !description.trim() || !activeBookingId) return;
    setIsSending(true);
    setSendError(null);

    try {
      const saved = await createDailyLog({
        don_dat_lich_id: activeBookingId,
        loai_nhat_ky: selectedTag,
        noi_dung: description.trim(),
      });
      // Chỉ thêm vào timeline khi backend đã lưu thành công.
      setAllLogs((prev) => [...prev, saved]);
      setDescription("");
      setSelectedTag("");
      setSentSuccess(true);
      setTimeout(() => setSentSuccess(false), 3000);
    } catch (err) {
      setSendError(err instanceof Error ? err.message : "Không thể gửi nhật ký ca làm.");
    } finally {
      setIsSending(false);
    }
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
        {isInShift && (
          <div className="flex items-center gap-2 px-4 py-2 bg-green-50 border border-green-200 rounded-2xl text-green-700 font-semibold text-sm">
            <span className="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
            Đang trong ca
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-5 gap-8">
        {/* Input Panel */}
        <div className="lg:col-span-2">
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sticky top-24">
            <h2 className="text-lg font-bold text-slate-900 mb-5">Thêm nhật ký mới</h2>

            {/* Chọn ca làm */}
            <div className="mb-5">
              <label htmlFor="shift-select" className="block text-base font-semibold text-slate-800 mb-2">
                Ca làm
              </label>
              {loadingShifts ? (
                <p className="text-sm text-slate-500">Đang tải ca làm...</p>
              ) : shifts.length === 0 ? (
                <p className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                  Bạn chưa có ca làm nào đã được nhận để ghi nhật ký.
                </p>
              ) : (
                <select
                  id="shift-select"
                  value={activeBookingId ?? ""}
                  onChange={(e) => setActiveBookingId(Number(e.target.value) || null)}
                  className="w-full h-12 px-3 rounded-xl border-2 border-slate-200 focus:border-teal-600 focus:outline-none text-base text-slate-800 bg-white"
                >
                  {shifts.map((shift) => (
                    <option key={shift.id} value={shift.id}>
                      {describeShift(shift)}
                    </option>
                  ))}
                </select>
              )}
            </div>

            {sendError && (
              <div className="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                {sendError}
              </div>
            )}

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
                    key={tag.value}
                    id={`tag-${tag.value}`}
                    onClick={() => setSelectedTag(tag.value === selectedTag ? "" : tag.value)}
                    className={`h-12 px-3 rounded-xl border-2 text-sm font-semibold flex items-center gap-2 transition-all ${selectedTag === tag.value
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
              disabled={!activeBookingId || !selectedTag || !description.trim() || isSending}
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
              {activeShift ? `Nhật ký ca ${describeShift(activeShift)}` : "Nhật ký ca làm"}
            </h2>

            {entries.length === 0 ? (
              <div className="text-center py-12">
                <div className="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                  <svg className="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                  </svg>
                </div>
                <p className="text-slate-500">Chưa có nhật ký nào cho ca này. Bắt đầu cập nhật ngay!</p>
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
                          <Image
                            src={entry.imageUrl}
                            alt="Ảnh nhật ký"
                            width={800}
                            height={192}
                            unoptimized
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
