"use client";

import { useEffect, useState } from "react";
import { getBookings, updateBookingStatus } from "@/lib/api";

type BookingStatus = "pending" | "accepted" | "rejected" | "completed" | "cancelled";

interface Booking {
  id: string;
  parentName: string;
  parentPhone: string;
  childName: string;
  childAge: number;
  address: string;
  date: string;
  timeStart: string;
  timeEnd: string;
  skills: string[];
  estimatedPay: number;
  notes: string;
  status: BookingStatus;
  createdAt: string;
}

interface RawBooking {
  id?: number;
  ten_phu_huynh?: string;
  sdt_phu_huynh?: string;
  ten_tre?: string;
  ngay_sinh_tre?: string;
  dia_chi_phu_huynh?: string;
  dia_chi_cham_soc?: string | null;
  thoi_gian_bat_dau?: string;
  thoi_gian_ket_thuc?: string;
  tong_tien?: number | string;
  ghi_chu_yeu_cau?: string;
  trang_thai?: string;
  created_at?: string;
}

const REJECT_REASONS = [
  "Bận việc đột xuất",
  "Khoảng cách quá xa",
  "Không phù hợp kỹ năng yêu cầu",
  "Đã nhận ca khác cùng thời điểm",
  "Lý do cá nhân khác",
];

const STATUS_STYLES: Record<BookingStatus, { label: string; color: string }> = {
  pending: { label: "Chờ xử lý", color: "bg-orange-50 text-orange-700 border-orange-200" },
  accepted: { label: "Đã chấp nhận", color: "bg-green-50 text-green-700 border-green-200" },
  rejected: { label: "Đã từ chối", color: "bg-rose-50 text-rose-700 border-rose-200" },
  completed: { label: "Hoàn thành", color: "bg-blue-50 text-blue-700 border-blue-200" },
  cancelled: { label: "Phụ huynh đã hủy", color: "bg-slate-100 text-slate-600 border-slate-200" },
};

function mapBookingStatus(status?: string): BookingStatus {
  switch (status) {
    case "PENDING":
      return "pending";
    case "ACCEPTED":
    case "CONFIRMED":
    case "IN_PROGRESS":
    case "WAITING_PARENT_CONFIRMATION":
      return "accepted";
    case "COMPLETED":
      return "completed";
    case "REJECTED":
      return "rejected";
    default:
      return "cancelled";
  }
}

// Ngày theo giờ địa phương (không cắt chuỗi UTC, tránh lệch ngày với ca sáng sớm).
function toLocalDate(value?: string) {
  if (!value) return "";
  const date = new Date(value);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
}

export default function CaregiverBookingsPage() {
  const [bookings, setBookings] = useState<Booking[]>([]);

  useEffect(() => {
    let isMounted = true;
    async function fetchLiveBookings() {
      try {
        const live = await getBookings();
        if (isMounted && live && live.length > 0) {
          const mapped: Booking[] = live.map((b: RawBooking, idx: number) => {
            const birthYear = b.ngay_sinh_tre ? new Date(b.ngay_sinh_tre).getFullYear() : null;
            const age = birthYear ? Math.max(0, new Date().getFullYear() - birthYear) : 0;
            return {
              id: "BK" + String(b.id || idx + 1).padStart(3, "0"),
              parentName: b.ten_phu_huynh || "Chưa cập nhật",
              parentPhone: b.sdt_phu_huynh || "",
              childName: b.ten_tre || "Chưa cập nhật",
              childAge: age,
              address: b.dia_chi_cham_soc || b.dia_chi_phu_huynh || "Chưa cập nhật",
              date: toLocalDate(b.thoi_gian_bat_dau),
              timeStart: b.thoi_gian_bat_dau ? new Date(b.thoi_gian_bat_dau).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" }) : "",
              timeEnd: b.thoi_gian_ket_thuc ? new Date(b.thoi_gian_ket_thuc).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" }) : "",
              skills: [],
              estimatedPay: Number(b.tong_tien) || 0,
              notes: b.ghi_chu_yeu_cau || "",
              status: mapBookingStatus(b.trang_thai),
              createdAt: b.created_at || new Date().toISOString(),
            };
          });
          setBookings(mapped);
        }
      } catch (err) {
        console.warn("Could not fetch live bookings:", err);
      }
    }
    fetchLiveBookings();
    return () => {
      isMounted = false;
    };
  }, []);
  const [activeTab, setActiveTab] = useState<"pending" | "all">("pending");
  const [expandedId, setExpandedId] = useState<string | null>(null);
  const [rejectModal, setRejectModal] = useState<{ id: string } | null>(null);
  const [rejectReason, setRejectReason] = useState<string>(REJECT_REASONS[0]);
  const [loadingId, setLoadingId] = useState<string | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const displayedBookings =
    activeTab === "pending"
      ? bookings.filter((b) => b.status === "pending")
      : bookings;

  const handleAccept = async (id: string) => {
    setLoadingId(id);
    setErrorMessage(null);
    try {
      await updateBookingStatus(id, "ACCEPTED");
      const refreshed = await getBookings();
      setBookings(refreshed.map((b: RawBooking, idx: number) => ({
        id: "BK" + String(b.id || idx + 1).padStart(3, "0"),
        parentName: b.ten_phu_huynh || "Chưa cập nhật",
        parentPhone: b.sdt_phu_huynh || "",
        childName: b.ten_tre || "Chưa cập nhật",
        childAge: b.ngay_sinh_tre ? Math.max(0, new Date().getFullYear() - new Date(b.ngay_sinh_tre).getFullYear()) : 0,
        address: b.dia_chi_cham_soc || b.dia_chi_phu_huynh || "Chưa cập nhật",
        date: toLocalDate(b.thoi_gian_bat_dau),
        timeStart: b.thoi_gian_bat_dau ? new Date(b.thoi_gian_bat_dau).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" }) : "",
        timeEnd: b.thoi_gian_ket_thuc ? new Date(b.thoi_gian_ket_thuc).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" }) : "",
        skills: [],
        estimatedPay: Number(b.tong_tien) || 0,
        notes: b.ghi_chu_yeu_cau || "",
        status: mapBookingStatus(b.trang_thai),
        createdAt: b.created_at || new Date().toISOString(),
      })));
    } catch (error: unknown) {
      setErrorMessage(error instanceof Error ? error.message : "Không thể chấp nhận yêu cầu.");
    } finally {
      setLoadingId(null);
    }
  };

  const handleReject = async () => {
    if (!rejectModal) return;
    setLoadingId(rejectModal.id);
    setErrorMessage(null);
    try {
      await updateBookingStatus(rejectModal.id, "REJECTED", rejectReason);
      setBookings((prev) =>
        prev.map((b) =>
          b.id === rejectModal.id ? { ...b, status: "rejected" } : b
        )
      );
      setRejectModal(null);
    } catch (error: unknown) {
      setErrorMessage(error instanceof Error ? error.message : "Không thể từ chối yêu cầu.");
    } finally {
      setLoadingId(null);
    }
  };

  const formatDate = (dateStr: string) => {
    const d = new Date(dateStr);
    return d.toLocaleDateString("vi-VN", { weekday: "long", day: "numeric", month: "numeric", year: "numeric" });
  };

  const formatCurrency = (amount: number) =>
    new Intl.NumberFormat("vi-VN").format(amount) + "đ";

  return (
    <div className="animate-fade-in-up">
      {errorMessage && (
        <div
          role="alert"
          className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800"
        >
          {errorMessage}
        </div>
      )}
      {/* Reject Modal */}
      {rejectModal && (
        <div className="fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 animate-fade-in-up">
            <h2 className="text-xl font-bold text-slate-900 mb-2">Từ chối yêu cầu</h2>
            <p className="text-slate-500 mb-6">Vui lòng chọn lý do từ chối để phụ huynh được biết.</p>
            <div className="space-y-2 mb-6">
              {REJECT_REASONS.map((reason) => (
                <label
                  key={reason}
                  className={`flex items-center gap-3 p-3 rounded-xl border-2 cursor-pointer transition-all ${rejectReason === reason
                      ? "border-rose-400 bg-rose-50"
                      : "border-slate-200 hover:border-slate-300"
                    }`}
                >
                  <input
                    type="radio"
                    name="reject-reason"
                    value={reason}
                    checked={rejectReason === reason}
                    onChange={() => setRejectReason(reason)}
                    className="accent-rose-500"
                  />
                  <span className="text-slate-700 font-medium">{reason}</span>
                </label>
              ))}
            </div>
            <div className="flex gap-3">
              <button
                id="cancel-reject-btn"
                onClick={() => setRejectModal(null)}
                className="flex-1 h-12 rounded-xl border-2 border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 transition-all"
              >
                Quay lại
              </button>
              <button
                id="confirm-reject-btn"
                onClick={handleReject}
                disabled={!!loadingId}
                className="flex-1 h-12 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold transition-all disabled:opacity-60"
              >
                {loadingId ? "Đang xử lý..." : "Xác nhận từ chối"}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Header */}
      <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
        <div>
          <h1 className="text-3xl font-bold text-slate-900">Yêu Cầu Đặt Lịch</h1>
          <p className="text-slate-500 mt-1">Xem và xử lý các đơn đặt lịch từ phụ huynh</p>
        </div>
        <div className="flex items-center gap-2 bg-white rounded-2xl border border-slate-200 p-1">
          <button
            id="tab-pending"
            onClick={() => setActiveTab("pending")}
            className={`px-5 py-2.5 rounded-xl text-sm font-semibold transition-all ${activeTab === "pending"
                ? "bg-teal-600 text-white shadow-sm"
                : "text-slate-600 hover:text-slate-900"
              }`}
          >
            Chờ xử lý ({bookings.filter((b) => b.status === "pending").length})
          </button>
          <button
            id="tab-all"
            onClick={() => setActiveTab("all")}
            className={`px-5 py-2.5 rounded-xl text-sm font-semibold transition-all ${activeTab === "all"
                ? "bg-teal-600 text-white shadow-sm"
                : "text-slate-600 hover:text-slate-900"
              }`}
          >
            Tất cả ({bookings.length})
          </button>
        </div>
      </div>

      {/* Bookings List */}
      {displayedBookings.length === 0 ? (
        <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-16 text-center">
          <div className="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg className="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5} d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
          </div>
          <h3 className="text-xl font-bold text-slate-700 mb-2">Chưa có yêu cầu nào</h3>
          <p className="text-slate-400">Các yêu cầu đặt lịch mới từ phụ huynh sẽ hiển thị tại đây.</p>
        </div>
      ) : (
        <div className="space-y-4">
          {displayedBookings.map((booking) => {
            const isExpanded = expandedId === booking.id;
            const statusStyle = STATUS_STYLES[booking.status];
            return (
              <div
                key={booking.id}
                className={`bg-white rounded-3xl border shadow-sm transition-all duration-200 overflow-hidden ${booking.status === "pending"
                    ? "border-orange-200 shadow-orange-50"
                    : "border-slate-200"
                  }`}
              >
                {/* Card Header */}
                <div
                  className="p-6 cursor-pointer"
                  onClick={() => setExpandedId(isExpanded ? null : booking.id)}
                >
                  <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-start gap-4">
                      <div className="w-12 h-12 rounded-2xl bg-linear-to-br from-teal-400 to-teal-600 flex items-center justify-center text-white font-bold flex-shrink-0">
                        {booking.parentName.charAt(3)}
                      </div>
                      <div>
                        <div className="flex items-center gap-2 mb-1">
                          <span className="font-bold text-slate-900 text-lg">{booking.parentName}</span>
                          <span className={`px-3 py-0.5 rounded-full text-xs font-semibold border ${statusStyle.color}`}>
                            {statusStyle.label}
                          </span>
                        </div>
                        <p className="text-slate-500 text-sm">
                          Bé: <span className="font-semibold text-slate-700">{booking.childName}</span>
                          {" "}({booking.childAge} tuổi) •{" "}
                          {formatDate(booking.date)} •{" "}
                          {booking.timeStart} – {booking.timeEnd}
                        </p>
                      </div>
                    </div>
                    <div className="flex items-center gap-4 flex-shrink-0">
                      <div className="text-right">
                        <div className="text-xl font-bold text-orange-600">
                          ~{formatCurrency(booking.estimatedPay)}
                        </div>
                        <div className="text-xs text-slate-400">Thù lao dự kiến</div>
                      </div>
                      <svg
                        className={`w-5 h-5 text-slate-400 transition-transform ${isExpanded ? "rotate-180" : ""}`}
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                      >
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
                      </svg>
                    </div>
                  </div>
                </div>

                {/* Expanded Details */}
                {isExpanded && (
                  <div className="px-6 pb-6 border-t border-slate-100 pt-6 space-y-5">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <p className="text-sm font-semibold text-slate-500 mb-1">📍 Địa chỉ làm việc</p>
                        <p className="text-base text-slate-800">{booking.address}</p>
                      </div>
                      <div>
                        <p className="text-sm font-semibold text-slate-500 mb-1">📞 Liên hệ phụ huynh</p>
                        <p className="text-base text-slate-800">{booking.parentPhone}</p>
                      </div>
                    </div>

                    <div>
                      <p className="text-sm font-semibold text-slate-500 mb-2">🎯 Kỹ năng yêu cầu</p>
                      <div className="flex flex-wrap gap-2">
                        {booking.skills.map((s) => (
                          <span
                            key={s}
                            className="px-3 py-1 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-sm font-medium"
                          >
                            {s}
                          </span>
                        ))}
                      </div>
                    </div>

                    {booking.notes && (
                      <div className="p-4 bg-orange-50 border border-orange-200 rounded-2xl">
                        <p className="text-sm font-semibold text-orange-800 mb-1">📝 Ghi chú từ phụ huynh</p>
                        <p className="text-base text-orange-700">{booking.notes}</p>
                      </div>
                    )}

                    {/* Action Buttons */}
                    {booking.status === "pending" && (
                      <div className="flex flex-col sm:flex-row gap-3 pt-2">
                        <button
                          id={`accept-btn-${booking.id}`}
                          onClick={() => handleAccept(booking.id)}
                          disabled={loadingId === booking.id}
                          className="flex-1 h-12 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm transition-all disabled:opacity-60 flex items-center justify-center gap-2"
                        >
                          <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                          </svg>
                          {loadingId === booking.id ? "Đang xử lý..." : "Chấp nhận ca làm"}
                        </button>
                        <button
                          id={`reject-btn-${booking.id}`}
                          onClick={() => setRejectModal({ id: booking.id })}
                          disabled={loadingId === booking.id}
                          className="flex-1 h-12 rounded-xl border-2 border-rose-300 text-rose-600 hover:bg-rose-50 font-bold text-base transition-all disabled:opacity-60 flex items-center justify-center gap-2"
                        >
                          <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                          </svg>
                          Từ chối
                        </button>
                      </div>
                    )}
                    {booking.status === "accepted" && (
                      <div className="flex items-center gap-2 p-3 bg-green-50 rounded-xl text-green-700 font-medium">
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                        </svg>
                        Bạn đã chấp nhận ca làm này
                      </div>
                    )}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
