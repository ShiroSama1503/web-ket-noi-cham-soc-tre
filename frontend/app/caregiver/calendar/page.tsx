"use client";

import { useState, useEffect } from "react";

const DAYS = ["Thứ 2", "Thứ 3", "Thứ 4", "Thứ 5", "Thứ 6", "Thứ 7", "Chủ Nhật"];
const TIME_SLOTS = [
  "06:00 - 08:00",
  "08:00 - 10:00",
  "10:00 - 12:00",
  "12:00 - 14:00",
  "14:00 - 16:00",
  "16:00 - 18:00",
  "18:00 - 20:00",
];

// 0 = trống, 1 = rảnh, 2 = đã đặt
type SlotState = 0 | 1 | 2;

const initialSlots: SlotState[][] = [
  [0, 1, 1, 0, 0, 0, 0], // 06-08
  [0, 1, 1, 1, 1, 0, 0], // 08-10
  [0, 0, 2, 2, 0, 0, 0], // 10-12  (đã đặt)
  [0, 0, 0, 0, 0, 1, 1], // 12-14
  [1, 1, 0, 0, 2, 1, 1], // 14-16  (thứ 6 đã đặt)
  [1, 1, 1, 1, 0, 0, 0], // 16-18
  [0, 0, 0, 0, 0, 0, 0], // 18-20
];

const bookedInfo: Record<string, { childName: string; address: string; parentName: string }> = {
  "2-2": { childName: "Bé Minh Anh", address: "123 Nguyễn Thị Minh Khai, Q.3", parentName: "Chị Lan" },
  "2-3": { childName: "Bé Minh Anh", address: "123 Nguyễn Thị Minh Khai, Q.3", parentName: "Chị Lan" },
  "4-4": { childName: "Bé Gia Hưng", address: "45 Lê Lợi, Q.1", parentName: "Anh Hùng" },
};

export default function CaregiverCalendarPage() {
  const [slots, setSlots] = useState<SlotState[][]>(
    initialSlots.map((row) => [...row])
  );
  const [saveSuccess, setSaveSuccess] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const [tooltip, setTooltip] = useState<{ row: number; col: number } | null>(null);
  // Track current week offset
  const [weekOffset] = useState(0);
  const [today, setToday] = useState<Date | null>(null);
  useEffect(() => {
    const timer = setTimeout(() => {
      setToday(new Date());
    }, 0);
    return () => clearTimeout(timer);
  }, []);
  const getWeekLabel = () => {
    if (!today) return "...";
    const start = new Date(today);
    start.setDate(today.getDate() - today.getDay() + 1 + weekOffset * 7);
    const end = new Date(start);
    end.setDate(start.getDate() + 6);
    const fmt = (d: Date) =>
      d.toLocaleDateString("vi-VN", { day: "numeric", month: "numeric" });

    return `${fmt(start)} – ${fmt(end)}`;
  };

  const toggleSlot = (row: number, col: number) => {
    if (slots[row][col] === 2) return; // đã có khách đặt, không cho sửa
    const updated = slots.map((r, ri) =>
      r.map((c, ci) => {
        if (ri === row && ci === col) {
          return (c === 1 ? 0 : 1) as SlotState;
        }
        return c;
      })
    );
    setSlots(updated);
  };

  const handleSave = async () => {
    setIsSaving(true);
    // TODO: Gọi API PUT /api/caregiver/availability
    await new Promise((r) => setTimeout(r, 900));
    setIsSaving(false);
    setSaveSuccess(true);
    setTimeout(() => setSaveSuccess(false), 3000);
  };

  const slotClass = (state: SlotState) => {
    if (state === 2)
      return "bg-teal-600 text-white cursor-default border-teal-700 shadow-sm";
    if (state === 1)
      return "bg-green-100 text-green-800 border-green-300 cursor-pointer hover:bg-green-200";
    return "bg-white text-slate-400 border-slate-200 cursor-pointer hover:bg-slate-50";
  };

  return (
    <div className="animate-fade-in-up">
      {/* Success Banner */}
      {saveSuccess && (
        <div className="mb-6 p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center gap-3 text-green-800 font-semibold text-base">
          <svg className="w-6 h-6 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
          </svg>
          Đã cập nhật lịch rảnh thành công!
        </div>
      )}

      {/* Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
          <h1 className="text-3xl font-bold text-slate-900">Lịch Làm Việc</h1>
          <p className="text-slate-500 mt-1">Nhấp vào ô để bật/tắt giờ rảnh của bạn</p>
        </div>
        <div className="flex items-center gap-3">
          <div className="px-4 py-2 bg-white rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
            📅 Tuần {getWeekLabel()}
          </div>
          <button
            id="save-calendar-btn"
            onClick={handleSave}
            disabled={isSaving}
            className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-base shadow-sm transition-all flex items-center gap-2 disabled:opacity-60"
          >
            {isSaving ? (
              <>
                <svg className="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                  <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Đang lưu...
              </>
            ) : (
              <>
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                </svg>
                Lưu lịch rảnh
              </>
            )}
          </button>
        </div>
      </div>

      {/* Legend */}
      <div className="flex flex-wrap gap-4 mb-6">
        {[
          { color: "bg-green-100 border-green-300", label: "Rảnh (có thể đặt)" },
          { color: "bg-teal-600", label: "Đã có khách đặt" },
          { color: "bg-white border-slate-200", label: "Trống / Bận" },
        ].map((item) => (
          <div key={item.label} className="flex items-center gap-2 text-sm text-slate-600">
            <div className={`w-5 h-5 rounded-md border ${item.color}`} />
            {item.label}
          </div>
        ))}
      </div>

      {/* Calendar Grid */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-x-auto">
        <table className="w-full min-w-[600px]">
          <thead>
            <tr className="border-b border-slate-200">
              <th className="py-4 px-4 text-left text-sm font-semibold text-slate-500 w-32">
                Khung giờ
              </th>
              {DAYS.map((day) => (
                <th key={day} className="py-4 px-2 text-center text-sm font-semibold text-slate-700">
                  {day}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {TIME_SLOTS.map((slot, rowIdx) => (
              <tr key={slot} className="border-b border-slate-100 last:border-0">
                <td className="py-3 px-4 text-sm font-medium text-slate-500 whitespace-nowrap">
                  {slot}
                </td>
                {DAYS.map((_, colIdx) => {
                  const state = slots[rowIdx][colIdx];
                  const bookedKey = `${rowIdx}-${colIdx}`;
                  const booked = bookedInfo[bookedKey];
                  return (
                    <td key={colIdx} className="py-2 px-2 text-center">
                      <div className="relative">
                        <button
                          id={`slot-${rowIdx}-${colIdx}`}
                          onClick={() => toggleSlot(rowIdx, colIdx)}
                          onMouseEnter={() => state === 2 && setTooltip({ row: rowIdx, col: colIdx })}
                          onMouseLeave={() => setTooltip(null)}
                          className={`w-full min-h-[48px] rounded-xl border text-xs font-medium transition-all duration-150 ${slotClass(state)}`}
                          aria-label={`${slot} ${DAYS[colIdx]}: ${state === 2 ? "Đã đặt" : state === 1 ? "Rảnh" : "Trống"}`}
                        >
                          {state === 2 ? (
                            <span className="text-xs leading-tight px-1">
                              {booked?.childName || "Đã đặt"}
                            </span>
                          ) : state === 1 ? (
                            "Rảnh"
                          ) : (
                            ""
                          )}
                        </button>
                        {/* Tooltip for booked slots */}
                        {tooltip?.row === rowIdx && tooltip?.col === colIdx && booked && (
                          <div className="absolute z-20 bottom-full left-1/2 -translate-x-1/2 mb-2 w-56 bg-slate-900 text-white text-xs rounded-xl p-3 shadow-lg">
                            <p className="font-semibold text-sm">{booked.childName}</p>
                            <p className="text-slate-300 mt-1">PH: {booked.parentName}</p>
                            <p className="text-slate-300">{booked.address}</p>
                            <div className="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-1/2 w-2 h-2 bg-slate-900 rotate-45"></div>
                          </div>
                        )}
                      </div>
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <p className="mt-4 text-sm text-slate-400 text-center">
        * Các ô màu xanh teal đậm là ca đã có khách đặt — không thể tự ý thay đổi.
        Nếu cần đổi lịch, vui lòng liên hệ phụ huynh hoặc đội hỗ trợ.
      </p>
    </div>
  );
}
