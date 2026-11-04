"use client";

import { useState, useEffect } from "react";
import {
  getCaregiverAvailability,
  updateCaregiverAvailability,
} from "@/lib/api";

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

const initialSlots: SlotState[][] = TIME_SLOTS.map(() =>
  DAYS.map(() => 0 as SlotState)
);

function getMonday(date: Date) {
  const monday = new Date(date);
  const day = monday.getDay() || 7;
  monday.setDate(monday.getDate() - day + 1);
  monday.setHours(0, 0, 0, 0);
  return monday;
}

function formatDate(date: Date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

export default function CaregiverCalendarPage() {
  const [slots, setSlots] = useState<SlotState[][]>(
    initialSlots.map((row) => [...row])
  );
  const [saveSuccess, setSaveSuccess] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [weekStart, setWeekStart] = useState("");
  const weekEnd = weekStart ? new Date(`${weekStart}T00:00:00`) : null;
  if (weekEnd) weekEnd.setDate(weekEnd.getDate() + 6);
  useEffect(() => {
    const timer = window.setTimeout(() => setWeekStart(formatDate(getMonday(new Date()))), 0);
    return () => window.clearTimeout(timer);
  }, []);
  useEffect(() => {
    if (!weekStart) return;
    let isMounted = true;
    getCaregiverAvailability(weekStart)
      .then(({ slots: availableSlots, booked, hasSchedule }) => {
        if (!isMounted) return;
        const nextSlots = TIME_SLOTS.map(() =>
          DAYS.map(() => (hasSchedule ? 0 : 1) as SlotState),
        );
        availableSlots.forEach((slot) => {
          const row = TIME_SLOTS.indexOf(`${slot.start.slice(0, 5)} - ${slot.end.slice(0, 5)}`);
          const col = slot.day - 1;
          if (row >= 0 && col >= 0 && col < DAYS.length) {
            nextSlots[row][col] = 1;
          }
        });
        booked.forEach((slot) => {
          const row = TIME_SLOTS.indexOf(`${slot.start.slice(0, 5)} - ${slot.end.slice(0, 5)}`);
          const col = slot.day - 1;
          if (row >= 0 && col >= 0 && col < DAYS.length) {
            nextSlots[row][col] = 2;
          }
        });
        setSlots(nextSlots);
      })
      .catch((error: unknown) => {
        if (isMounted) {
          setErrorMessage(
            error instanceof Error ? error.message : "Không thể tải lịch rảnh.",
          );
        }
      })
      .finally(() => {
        if (isMounted) setIsLoading(false);
      });

    return () => { isMounted = false; };
  }, [weekStart]);
  const getWeekLabel = () => {
    if (!weekStart || !weekEnd) return "...";
    const fmt = (d: Date) =>
      d.toLocaleDateString("vi-VN", { day: "numeric", month: "numeric" });

    return `${fmt(new Date(`${weekStart}T00:00:00`))} – ${fmt(weekEnd)}`;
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

  const setAllEditableSlots = (state: 0 | 1) => {
    setSlots((current) => current.map((row) => row.map((cell) => cell === 2 ? 2 : state)));
  };

  const handleSave = async () => {
    setIsSaving(true);
    setErrorMessage(null);

    try {
      const selectedSlots = slots.flatMap((row, rowIndex) =>
        row.flatMap((state, colIndex) => {
          if (state !== 1) return [];
          const [start, end] = TIME_SLOTS[rowIndex].split(" - ");
          return [{ day: colIndex + 1, start, end }];
        }),
      );
      await updateCaregiverAvailability(selectedSlots, weekStart);
      setSaveSuccess(true);
      window.setTimeout(() => setSaveSuccess(false), 3000);
    } catch (error: unknown) {
      setErrorMessage(
        error instanceof Error ? error.message : "Không thể cập nhật lịch rảnh.",
      );
    } finally {
      setIsSaving(false);
    }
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
      {errorMessage && (
        <div
          role="alert"
          className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800"
        >
          {errorMessage}
        </div>
      )}

      {/* Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
          <h1 className="text-3xl font-bold text-slate-900">Lịch Làm Việc</h1>
          <p className="text-slate-500 mt-1">Nhấp vào ô để bật/tắt giờ rảnh của bạn</p>
        </div>
        <div className="flex items-center gap-3">
          <div className="flex items-center gap-2">
            <button type="button" disabled={!weekStart} onClick={() => setWeekStart((current) => { const next = new Date(`${current}T00:00:00`); next.setDate(next.getDate() - 7); return formatDate(next); })} className="h-10 w-10 rounded-xl border border-slate-200 bg-white text-lg font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50" aria-label="Tuần trước">‹</button>
            <div className="px-4 py-2 bg-white rounded-xl border border-slate-200 text-sm font-medium text-slate-700">📅 Tuần {getWeekLabel()}</div>
            <button type="button" disabled={!weekStart} onClick={() => setWeekStart((current) => { const next = new Date(`${current}T00:00:00`); next.setDate(next.getDate() + 7); return formatDate(next); })} className="h-10 w-10 rounded-xl border border-slate-200 bg-white text-lg font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50" aria-label="Tuần sau">›</button>
          </div>
          <button
            id="save-calendar-btn"
            onClick={handleSave}
            disabled={isSaving || isLoading}
            className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-base shadow-sm transition-all flex items-center gap-2 disabled:opacity-60"
          >
            {isLoading ? (
              "Đang tải..."
            ) : isSaving ? (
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

        <div className="mt-4 flex flex-wrap justify-end gap-3">
          <button type="button" onClick={() => setAllEditableSlots(1)} disabled={isLoading || isSaving} className="rounded-xl border border-green-300 bg-green-50 px-4 py-2 text-sm font-bold text-green-700 disabled:opacity-50">Chọn rảnh toàn bộ</button>
          <button type="button" onClick={() => setAllEditableSlots(0)} disabled={isLoading || isSaving} className="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 disabled:opacity-50">Chọn bận toàn bộ</button>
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
                  return (
                    <td key={colIdx} className="py-2 px-2 text-center">
                      <div className="relative">
                        <button
                          id={`slot-${rowIdx}-${colIdx}`}
                          onClick={() => toggleSlot(rowIdx, colIdx)}
                          className={`w-full min-h-[48px] rounded-xl border text-xs font-medium transition-all duration-150 ${slotClass(state)}`}
                          aria-label={`${slot} ${DAYS[colIdx]}: ${state === 2 ? "Đã đặt" : state === 1 ? "Rảnh" : "Trống"}`}
                        >
                          {state === 2 ? (
                            <span className="text-xs leading-tight px-1">
                              Đã đặt
                            </span>
                          ) : state === 1 ? (
                            "Rảnh"
                          ) : (
                            ""
                          )}
                        </button>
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
