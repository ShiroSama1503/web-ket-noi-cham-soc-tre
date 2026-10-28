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

export default function CaregiverCalendarPage() {
  const [slots, setSlots] = useState<SlotState[][]>(
    initialSlots.map((row) => [...row])
  );
  const [saveSuccess, setSaveSuccess] = useState(false);
  const [isSaving, setIsSaving] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  // Track current week offset
  const [weekOffset] = useState(0);
  const [today, setToday] = useState<Date | null>(null);
  useEffect(() => {
    const todayTimer = window.setTimeout(() => setToday(new Date()), 0);

    let isMounted = true;
    getCaregiverAvailability()
      .then(({ slots: availableSlots, booked }) => {
        if (!isMounted) return;
        const nextSlots = initialSlots.map((row) => [...row]);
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

    return () => {
      window.clearTimeout(todayTimer);
      isMounted = false;
    };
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
    setErrorMessage(null);

    try {
      const selectedSlots = slots.flatMap((row, rowIndex) =>
        row.flatMap((state, colIndex) => {
          if (state !== 1) return [];
          const [start, end] = TIME_SLOTS[rowIndex].split(" - ");
          return [{ day: colIndex + 1, start, end }];
        }),
      );
      await updateCaregiverAvailability(selectedSlots);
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
          <div className="px-4 py-2 bg-white rounded-xl border border-slate-200 text-sm font-medium text-slate-700">
            📅 Tuần {getWeekLabel()}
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
