"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Calendar as CalendarIcon,
  Clock,
  CheckCircle2,
  Lock,
  ChevronLeft,
  ChevronRight,
  Info,
  Sparkles,
  Save,
  AlertCircle
} from "lucide-react";

type SlotStatus = "FREE" | "BUSY" | "BOOKED";

interface TimeSlot {
  id: string;
  timeRange: string;
  status: SlotStatus;
  bookingInfo?: {
    childName: string;
    parentName: string;
    address: string;
  };
}

interface DaySchedule {
  dayName: string;
  dateStr: string;
  slots: {
    morning: TimeSlot;
    afternoon: TimeSlot;
    evening: TimeSlot;
  };
}

export default function CaregiverSmartCalendarPage() {
  const [showToast, setShowToast] = useState(false);

  const [weekSchedule, setWeekSchedule] = useState<DaySchedule[]>([
    {
      dayName: "Thứ Hai",
      dateStr: "02/11",
      slots: {
        morning: {
          id: "mon-m",
          timeRange: "08:00 - 12:00",
          status: "BOOKED",
          bookingInfo: {
            childName: "Bé Bắp (5 tuổi)",
            parentName: "Chị Hạnh",
            address: "123 Nguyễn Văn Hưởng, Thảo Điền"
          }
        },
        afternoon: { id: "mon-a", timeRange: "13:30 - 17:30", status: "FREE" },
        evening: { id: "mon-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    },
    {
      dayName: "Thứ Ba",
      dateStr: "03/11",
      slots: {
        morning: { id: "tue-m", timeRange: "08:00 - 12:00", status: "FREE" },
        afternoon: { id: "tue-a", timeRange: "13:30 - 17:30", status: "FREE" },
        evening: { id: "tue-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    },
    {
      dayName: "Thứ Tư",
      dateStr: "04/11",
      slots: {
        morning: {
          id: "wed-m",
          timeRange: "08:00 - 12:00",
          status: "BOOKED",
          bookingInfo: {
            childName: "Bé Tin (3 tuổi)",
            parentName: "Chị Bảo Trâm",
            address: "Khu biệt thự Chateau, Quận 7"
          }
        },
        afternoon: { id: "wed-a", timeRange: "13:30 - 17:30", status: "FREE" },
        evening: { id: "wed-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    },
    {
      dayName: "Thứ Năm",
      dateStr: "05/11",
      slots: {
        morning: { id: "thu-m", timeRange: "08:00 - 12:00", status: "FREE" },
        afternoon: { id: "thu-a", timeRange: "13:30 - 17:30", status: "FREE" },
        evening: { id: "thu-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    },
    {
      dayName: "Thứ Sáu",
      dateStr: "06/11",
      slots: {
        morning: {
          id: "fri-m",
          timeRange: "08:00 - 12:00",
          status: "BOOKED",
          bookingInfo: {
            childName: "Bé Bắp (5 tuổi)",
            parentName: "Chị Hạnh",
            address: "123 Nguyễn Văn Hưởng, Thảo Điền"
          }
        },
        afternoon: { id: "fri-a", timeRange: "13:30 - 17:30", status: "FREE" },
        evening: { id: "fri-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    },
    {
      dayName: "Thứ Bảy",
      dateStr: "07/11",
      slots: {
        morning: { id: "sat-m", timeRange: "08:00 - 12:00", status: "FREE" },
        afternoon: { id: "sat-a", timeRange: "13:30 - 17:30", status: "FREE" },
        evening: { id: "sat-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    },
    {
      dayName: "Chủ Nhật",
      dateStr: "08/11",
      slots: {
        morning: { id: "sun-m", timeRange: "08:00 - 12:00", status: "BUSY" },
        afternoon: { id: "sun-a", timeRange: "13:30 - 17:30", status: "BUSY" },
        evening: { id: "sun-e", timeRange: "18:00 - 21:00", status: "BUSY" }
      }
    }
  ]);

  // Toggle Free <-> Busy
  const toggleSlot = (
    dayIndex: number,
    period: "morning" | "afternoon" | "evening"
  ) => {
    const current = weekSchedule[dayIndex].slots[period];
    if (current.status === "BOOKED") {
      alert(
        "Khung giờ này đã có khách đặt và khóa hệ thống! Để hủy ca, bạn cần vào mục Quản lý yêu cầu để gửi yêu cầu hủy lịch."
      );
      return;
    }

    const newStatus: SlotStatus = current.status === "FREE" ? "BUSY" : "FREE";
    const updated = [...weekSchedule];
    updated[dayIndex].slots[period] = {
      ...current,
      status: newStatus
    };
    setWeekSchedule(updated);
  };

  const handleSave = () => {
    setShowToast(true);
    setTimeout(() => setShowToast(false), 3000);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-7xl">
        {/* Toast thông báo lưu */}
        {showToast && (
          <div className="mb-6 rounded-2xl bg-teal-600 p-4 text-white shadow-md flex items-center justify-between animate-in fade-in slide-in-from-top-4">
            <div className="flex items-center gap-3">
              <CheckCircle2 className="w-6 h-6 text-white shrink-0" />
              <span className="font-semibold text-base">
                Lịch làm việc tuần này đã được đồng bộ trực tiếp lên hệ thống tìm kiếm của Phụ huynh!
              </span>
            </div>
          </div>
        )}

        {/* Tiêu đề & Điều hướng tuần */}
        <div className="pb-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
              <CalendarIcon className="w-3.5 h-3.5 text-teal-600" />
              Lịch làm việc thông minh (Smart Calendar)
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Quản Lý Khung Giờ Rảnh & Đã Đặt
            </h1>
            <p className="mt-1 text-base text-slate-600">
              Nhấp nhẹ vào từng ô để chuyển đổi giữa <strong>Rảnh (Xanh)</strong> và <strong>Bận (Xám)</strong>. Các ca đã có phụ huynh đặt sẽ tự động khóa.
            </p>
          </div>

          <div className="flex items-center gap-3">
            <button
              onClick={handleSave}
              className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm hover:shadow transition flex items-center gap-2"
            >
              <Save className="w-4 h-4" />
              Lưu Lịch Làm Việc
            </button>
          </div>
        </div>

        {/* Chú giải trạng thái */}
        <div className="mt-6 p-4 rounded-2xl bg-white border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-4 text-sm font-semibold">
          <div className="flex flex-wrap items-center gap-4 sm:gap-6">
            <div className="flex items-center gap-2">
              <div className="w-4 h-4 rounded-md bg-emerald-500" />
              <span className="text-slate-700">Rảnh (Sẵn sàng nhận lịch)</span>
            </div>
            <div className="flex items-center gap-2">
              <div className="w-4 h-4 rounded-md bg-teal-700" />
              <span className="text-slate-700">Đã khóa (Phụ huynh đã đặt ca)</span>
            </div>
            <div className="flex items-center gap-2">
              <div className="w-4 h-4 rounded-md bg-slate-200" />
              <span className="text-slate-500">Bận (Nghỉ việc riêng)</span>
            </div>
          </div>

          <span className="text-xs text-slate-400">
            Tuần: 02/11/2026 — 08/11/2026
          </span>
        </div>

        {/* Lưới lịch 7 ngày trong tuần */}
        <div className="mt-6 grid grid-cols-1 md:grid-cols-7 gap-3 sm:gap-4">
          {weekSchedule.map((day, dayIdx) => (
            <div
              key={day.dayName}
              className="rounded-3xl bg-white border border-slate-200 p-4 shadow-xs flex flex-col justify-between"
            >
              {/* Header ngày */}
              <div className="text-center pb-3 border-b border-slate-100">
                <span className="font-extrabold text-slate-900 text-base block">
                  {day.dayName}
                </span>
                <span className="text-xs text-slate-400 font-semibold">
                  {day.dateStr}
                </span>
              </div>

              {/* 3 Khung giờ: Sáng, Chiều, Tối */}
              <div className="mt-4 space-y-3 flex-1">
                {/* Buổi sáng */}
                <div>
                  <span className="text-[11px] uppercase font-bold text-slate-400 block mb-1">
                    Buổi Sáng (8h - 12h)
                  </span>
                  <div
                    onClick={() => toggleSlot(dayIdx, "morning")}
                    className={`p-3 rounded-2xl text-xs font-bold cursor-pointer transition select-none flex flex-col justify-between min-h-[82px] ${
                      day.slots.morning.status === "BOOKED"
                        ? "bg-teal-700 text-white shadow-xs"
                        : day.slots.morning.status === "FREE"
                        ? "bg-emerald-50 text-emerald-800 border-2 border-emerald-400 hover:bg-emerald-100"
                        : "bg-slate-100 text-slate-400 border border-slate-200 hover:bg-slate-200"
                    }`}
                  >
                    {day.slots.morning.status === "BOOKED" ? (
                      <>
                        <div className="flex items-center justify-between">
                          <span className="font-black">ĐÃ ĐẶT</span>
                          <Lock className="w-3.5 h-3.5" />
                        </div>
                        <span className="text-[11px] font-semibold text-teal-100 mt-1">
                          {day.slots.morning.bookingInfo?.childName}
                        </span>
                      </>
                    ) : day.slots.morning.status === "FREE" ? (
                      <>
                        <span className="text-emerald-700 font-black">✓ RẢNH</span>
                        <span className="text-[10px] text-emerald-600 font-normal mt-1">
                          Bấm để đổi Bận
                        </span>
                      </>
                    ) : (
                      <>
                        <span className="font-bold">BẬN</span>
                        <span className="text-[10px] text-slate-400 font-normal mt-1">
                          Bấm để mở Rảnh
                        </span>
                      </>
                    )}
                  </div>
                </div>

                {/* Buổi chiều */}
                <div>
                  <span className="text-[11px] uppercase font-bold text-slate-400 block mb-1">
                    Buổi Chiều (13h30 - 17h30)
                  </span>
                  <div
                    onClick={() => toggleSlot(dayIdx, "afternoon")}
                    className={`p-3 rounded-2xl text-xs font-bold cursor-pointer transition select-none flex flex-col justify-between min-h-[82px] ${
                      day.slots.afternoon.status === "BOOKED"
                        ? "bg-teal-700 text-white shadow-xs"
                        : day.slots.afternoon.status === "FREE"
                        ? "bg-emerald-50 text-emerald-800 border-2 border-emerald-400 hover:bg-emerald-100"
                        : "bg-slate-100 text-slate-400 border border-slate-200 hover:bg-slate-200"
                    }`}
                  >
                    {day.slots.afternoon.status === "BOOKED" ? (
                      <>
                        <div className="flex items-center justify-between">
                          <span className="font-black">ĐÃ ĐẶT</span>
                          <Lock className="w-3.5 h-3.5" />
                        </div>
                        <span className="text-[11px] font-semibold text-teal-100 mt-1">
                          {day.slots.afternoon.bookingInfo?.childName}
                        </span>
                      </>
                    ) : day.slots.afternoon.status === "FREE" ? (
                      <>
                        <span className="text-emerald-700 font-black">✓ RẢNH</span>
                        <span className="text-[10px] text-emerald-600 font-normal mt-1">
                          Bấm để đổi Bận
                        </span>
                      </>
                    ) : (
                      <>
                        <span className="font-bold">BẬN</span>
                        <span className="text-[10px] text-slate-400 font-normal mt-1">
                          Bấm để mở Rảnh
                        </span>
                      </>
                    )}
                  </div>
                </div>

                {/* Buổi tối */}
                <div>
                  <span className="text-[11px] uppercase font-bold text-slate-400 block mb-1">
                    Buổi Tối (18h - 21h)
                  </span>
                  <div
                    onClick={() => toggleSlot(dayIdx, "evening")}
                    className={`p-3 rounded-2xl text-xs font-bold cursor-pointer transition select-none flex flex-col justify-between min-h-[82px] ${
                      day.slots.evening.status === "BOOKED"
                        ? "bg-teal-700 text-white shadow-xs"
                        : day.slots.evening.status === "FREE"
                        ? "bg-emerald-50 text-emerald-800 border-2 border-emerald-400 hover:bg-emerald-100"
                        : "bg-slate-100 text-slate-400 border border-slate-200 hover:bg-slate-200"
                    }`}
                  >
                    {day.slots.evening.status === "FREE" ? (
                      <>
                        <span className="text-emerald-700 font-black">✓ RẢNH</span>
                        <span className="text-[10px] text-emerald-600 font-normal mt-1">
                          Bấm để đổi Bận
                        </span>
                      </>
                    ) : (
                      <>
                        <span className="font-bold">BẬN</span>
                        <span className="text-[10px] text-slate-400 font-normal mt-1">
                          Bấm để mở Rảnh
                        </span>
                      </>
                    )}
                  </div>
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
