"use client";

import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { CalendarCheck, ClipboardList, Search, AlertTriangle, Wallet, MapPin } from "lucide-react";
import {
  BookingStatusCode,
  ParentBooking,
  PaymentAccount,
  cancelBooking,
  getParentBookings,
} from "@/lib/api";
import {
  BOOKING_STATUS_LABELS,
  CANCELLABLE_STATUSES,
  formatVnd,
  unitLabel,
} from "@/lib/booking";

type FilterKey = "active" | "history";

// Đơn còn cần theo dõi; các trạng thái còn lại được xem là lịch sử.
const ACTIVE_STATUSES: BookingStatusCode[] = [
  "PENDING",
  "ACCEPTED",
  "CONFIRMED",
  "IN_PROGRESS",
  "WAITING_PARENT_CONFIRMATION",
];

const DEPOSIT_STATUS_LABELS: Record<string, string> = {
  PENDING: "Chờ đối soát",
  SUCCEEDED: "Đã nhận cọc",
  FAILED: "Thanh toán lỗi",
  REFUNDED: "Đã hoàn cọc",
  CANCELLED: "Đã hủy",
};

function formatDateTime(value: string) {
  return new Date(value).toLocaleString("vi-VN", {
    weekday: "short",
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function formatTime(value: string) {
  return new Date(value).toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" });
}

export default function ParentBookingsPage() {
  const [bookings, setBookings] = useState<ParentBooking[]>([]);
  const [paymentAccount, setPaymentAccount] = useState<PaymentAccount | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [filter, setFilter] = useState<FilterKey>("active");
  const [cancellingId, setCancellingId] = useState<number | null>(null);
  const [actionError, setActionError] = useState<string | null>(null);
  const [actionMessage, setActionMessage] = useState<string | null>(null);
  // Thời điểm tải dữ liệu, dùng để đánh dấu đơn đã quá hạn cọc.
  const [loadedAt, setLoadedAt] = useState(0);

  const load = useCallback(async () => {
    const result = await getParentBookings();
    setBookings(result.bookings);
    setPaymentAccount(result.paymentAccount);
    setLoadedAt(Date.now());
  }, []);

  useEffect(() => {
    let active = true;
    getParentBookings()
      .then((result) => {
        if (!active) return;
        setBookings(result.bookings);
        setPaymentAccount(result.paymentAccount);
        setLoadedAt(Date.now());
      })
      .catch((error: unknown) => {
        if (active) {
          setLoadError(error instanceof Error ? error.message : "Không thể tải danh sách đơn.");
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleCancel = async (booking: ParentBooking) => {
    const reason = window.prompt(
      `Hủy đơn #${booking.id} với ${booking.ten_nguoi_giu_tre}?\nNhập lý do (không bắt buộc):`,
      "",
    );
    if (reason === null) return; // Người dùng bấm Hủy trong hộp thoại.

    setCancellingId(booking.id);
    setActionError(null);
    setActionMessage(null);
    try {
      await cancelBooking(booking.id, reason.trim() || undefined);
      await load();
      setActionMessage(`Đã hủy đơn #${booking.id}.`);
    } catch (error: unknown) {
      setActionError(error instanceof Error ? error.message : "Không thể hủy đơn.");
    } finally {
      setCancellingId(null);
    }
  };

  const visibleBookings = bookings.filter((booking) =>
    filter === "active"
      ? ACTIVE_STATUSES.includes(booking.trang_thai)
      : !ACTIVE_STATUSES.includes(booking.trang_thai),
  );
  const activeCount = bookings.filter((b) => ACTIVE_STATUSES.includes(b.trang_thai)).length;

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-4xl">
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-slate-200">
          <div>
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
              <ClipboardList className="w-3.5 h-3.5 text-teal-600" />
              Phân hệ Phụ huynh
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">Đơn đặt lịch của tôi</h1>
            <p className="mt-2 text-base text-slate-600">
              Theo dõi trạng thái yêu cầu, thông tin chuyển khoản cọc và hủy đơn khi cần.
            </p>
          </div>
          <Link
            href="/parent/search"
            className="h-12 px-5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold flex items-center justify-center gap-2 shrink-0"
          >
            <Search className="w-5 h-5" />
            Đặt lịch mới
          </Link>
        </div>

        <div className="mt-6 flex gap-2">
          {([
            ["active", `Đang theo dõi (${activeCount})`],
            ["history", `Lịch sử (${bookings.length - activeCount})`],
          ] as Array<[FilterKey, string]>).map(([key, label]) => (
            <button
              key={key}
              type="button"
              onClick={() => setFilter(key)}
              className={`h-11 px-4 rounded-xl text-sm font-semibold border-2 transition ${
                filter === key
                  ? "border-teal-600 bg-teal-50 text-teal-800"
                  : "border-slate-200 bg-white text-slate-600 hover:border-slate-300"
              }`}
            >
              {label}
            </button>
          ))}
        </div>

        {actionMessage && (
          <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">
            {actionMessage}
          </div>
        )}
        {actionError && (
          <div role="alert" className="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm font-semibold text-rose-800">
            {actionError}
          </div>
        )}

        <div className="mt-6 space-y-4">
          {loading ? (
            <p className="rounded-2xl border border-slate-200 bg-white p-6 text-center text-slate-500">
              Đang tải danh sách đơn...
            </p>
          ) : loadError ? (
            <div role="alert" className="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-rose-800">
              <AlertTriangle className="w-8 h-8 mx-auto mb-2" />
              <p className="font-semibold">{loadError}</p>
            </div>
          ) : visibleBookings.length === 0 ? (
            <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">
              <CalendarCheck className="w-10 h-10 mx-auto mb-3 text-slate-300" />
              {filter === "active" ? "Bạn chưa có đơn nào đang theo dõi." : "Chưa có đơn nào trong lịch sử."}
            </div>
          ) : (
            visibleBookings.map((booking) => {
              const status = BOOKING_STATUS_LABELS[booking.trang_thai] ?? BOOKING_STATUS_LABELS.PENDING;
              const canCancel = CANCELLABLE_STATUSES.includes(booking.trang_thai);
              const depositPending =
                booking.trang_thai_coc === "PENDING" &&
                (booking.trang_thai === "PENDING" || booking.trang_thai === "ACCEPTED");
              const depositExpired =
                depositPending &&
                booking.han_thanh_toan_coc !== null &&
                new Date(booking.han_thanh_toan_coc).getTime() < loadedAt;

              return (
                <article key={booking.id} className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
                  <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                      <p className="text-xs font-semibold text-slate-400">Đơn #{booking.id}</p>
                      <h2 className="text-lg font-bold text-slate-900">
                        {booking.ten_nguoi_giu_tre} • bé {booking.ten_tre}
                      </h2>
                      <p className="mt-1 text-sm text-slate-600">
                        {formatDateTime(booking.thoi_gian_bat_dau)} – {formatTime(booking.thoi_gian_ket_thuc)}
                      </p>
                    </div>
                    <span className={`px-3 py-1 rounded-full border text-xs font-bold ${status.className}`}>
                      {status.label}
                    </span>
                  </div>

                  <p className="mt-2 text-sm text-slate-500">{status.description}</p>
                  {booking.dia_chi_cham_soc && (
                    <p className="mt-1 flex items-start gap-1.5 text-sm text-slate-700">
                      <MapPin className="w-4 h-4 mt-0.5 shrink-0 text-teal-600" />
                      {booking.dia_chi_cham_soc}
                    </p>
                  )}

                  {booking.trang_thai === "REJECTED" && booking.ly_do_tu_choi && (
                    <p className="mt-2 rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-800">
                      Lý do từ chối: {booking.ly_do_tu_choi}
                    </p>
                  )}

                  <dl className="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                    <div>
                      <dt className="text-slate-500">Gói</dt>
                      <dd className="font-semibold text-slate-800">{booking.ten_goi_dich_vu_snapshot}</dd>
                    </div>
                    <div>
                      <dt className="text-slate-500">Số lượng</dt>
                      <dd className="font-semibold text-slate-800">
                        {Number(booking.so_luong_tinh_tien)} {unitLabel(booking.don_vi_tinh_snapshot)}
                      </dd>
                    </div>
                    <div>
                      <dt className="text-slate-500">Tổng tiền</dt>
                      <dd className="font-semibold text-slate-800">{formatVnd(booking.tong_tien)}</dd>
                    </div>
                    <div>
                      <dt className="text-slate-500">Tiền cọc</dt>
                      <dd className="font-semibold text-orange-600">
                        {formatVnd(booking.tien_coc)}
                        {booking.trang_thai_coc && (
                          <span className="block text-xs font-medium text-slate-500">
                            {DEPOSIT_STATUS_LABELS[booking.trang_thai_coc] ?? booking.trang_thai_coc}
                          </span>
                        )}
                      </dd>
                    </div>
                  </dl>

                  {booking.ghi_chu_yeu_cau && (
                    <p className="mt-3 whitespace-pre-line rounded-xl bg-slate-50 border border-slate-100 p-3 text-sm text-slate-600">
                      {booking.ghi_chu_yeu_cau}
                    </p>
                  )}

                  {depositPending && (
                    <div className="mt-4 rounded-2xl border border-orange-200 bg-orange-50 p-4 text-sm space-y-1">
                      <p className="font-bold text-orange-800 flex items-center gap-2">
                        <Wallet className="w-4 h-4" />
                        Chuyển khoản cọc
                      </p>
                      <p>Ngân hàng: <strong>{paymentAccount?.bank_name || "Chưa cấu hình"}</strong></p>
                      <p>Số tài khoản: <strong className="font-mono">{paymentAccount?.account_number || "Chưa cấu hình"}</strong></p>
                      <p>Chủ tài khoản: <strong>{paymentAccount?.account_name || "Chưa cấu hình"}</strong></p>
                      <p>Số tiền: <strong className="text-orange-700">{formatVnd(booking.tien_coc)}</strong></p>
                      <p>Nội dung: <strong className="font-mono">{booking.noi_dung_chuyen_khoan}</strong></p>
                      {booking.han_thanh_toan_coc && (
                        <p className={depositExpired ? "font-semibold text-rose-700" : "text-orange-800"}>
                          {depositExpired ? "Đã quá hạn cọc lúc " : "Hạn chuyển cọc: "}
                          {formatDateTime(booking.han_thanh_toan_coc)}
                        </p>
                      )}
                    </div>
                  )}

                  <div className="mt-4 flex flex-wrap gap-3">
                    <Link
                      href={`/parent/caregiver/${booking.nguoi_giu_tre_id}`}
                      className="h-11 px-4 rounded-xl border-2 border-slate-200 hover:bg-slate-50 text-sm font-semibold text-slate-700 flex items-center"
                    >
                      Xem người giữ trẻ
                    </Link>
                    {["ACCEPTED", "CONFIRMED", "IN_PROGRESS", "WAITING_PARENT_CONFIRMATION", "COMPLETED"].includes(
                      booking.trang_thai,
                    ) && (
                      <Link
                        href="/parent/daily-log"
                        className="h-11 px-4 rounded-xl border-2 border-slate-200 hover:bg-slate-50 text-sm font-semibold text-slate-700 flex items-center"
                      >
                        Nhật ký ca làm
                      </Link>
                    )}
                    {canCancel && (
                      <button
                        type="button"
                        onClick={() => handleCancel(booking)}
                        disabled={cancellingId === booking.id}
                        className="h-11 px-4 rounded-xl border-2 border-rose-300 text-rose-700 hover:bg-rose-50 text-sm font-semibold disabled:opacity-50"
                      >
                        {cancellingId === booking.id ? "Đang hủy..." : "Hủy đơn"}
                      </button>
                    )}
                  </div>
                </article>
              );
            })
          )}
        </div>
      </div>
    </div>
  );
}
