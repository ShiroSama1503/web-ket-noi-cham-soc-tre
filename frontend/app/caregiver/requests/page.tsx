"use client";

import { useState } from "react";
import Link from "next/link";
import {
  ClipboardList,
  CheckCircle2,
  XCircle,
  Clock,
  MapPin,
  Baby,
  DollarSign,
  Phone,
  AlertCircle,
  X,
  Eye,
  CalendarCheck
} from "lucide-react";

interface BookingRequest {
  id: number;
  parentName: string;
  childName: string;
  childAge: number;
  childAvatar: string;
  allergyNotice: string;
  address: string;
  bookingDate: string;
  timeRange: string;
  totalHours: number;
  earnings: number;
  skillsRequested: string[];
  status: "PENDING" | "ACCEPTED" | "REJECTED" | "COMPLETED";
}

export default function CaregiverBookingRequestsPage() {
  const [activeTab, setActiveTab] = useState<"PENDING" | "ACCEPTED" | "ALL">(
    "PENDING"
  );
  const [rejectingRequest, setRejectingRequest] =
    useState<BookingRequest | null>(null);
  const [rejectReason, setRejectReason] = useState("Bận việc đột xuất");

  const [requests, setRequests] = useState<BookingRequest[]>([
    {
      id: 101,
      parentName: "Chị Trần Thị Hạnh",
      childName: "Nguyễn Gia Hưng (Bé Bắp)",
      childAge: 5,
      childAvatar: "👦",
      allergyNotice: "Dị ứng lạc (đậu phộng) nặng, hen suyễn khi trời lạnh.",
      address: "123 Nguyễn Văn Hưởng, Phường Thảo Điền, TP. Thủ Đức",
      bookingDate: "02/11/2026",
      timeRange: "08:30 - 12:30",
      totalHours: 4,
      earnings: 480000,
      skillsRequested: ["Chăm sóc ăn dặm", "Tiếng Anh giao tiếp", "Toán tư duy"],
      status: "PENDING"
    },
    {
      id: 102,
      parentName: "Anh Nguyễn Hoàng Nam",
      childName: "Nguyễn Tuệ Mẫn (Bé Nhím)",
      childAge: 2,
      childAvatar: "👧",
      allergyNotice: "Không có dị ứng thực phẩm.",
      address: "Chung cư Sunrise City, Phường Tân Hưng, Quận 7",
      bookingDate: "03/11/2026",
      timeRange: "14:00 - 18:00",
      totalHours: 4,
      earnings: 480000,
      skillsRequested: ["Rèn luyện nề nếp", "Kể chuyện & phát triển tư duy"],
      status: "PENDING"
    },
    {
      id: 103,
      parentName: "Chị Lê Bảo Trâm",
      childName: "Phạm Minh Tin (Bé Tin)",
      childAge: 3,
      childAvatar: "👦",
      allergyNotice: "Dị ứng tôm cua biển.",
      address: "Khu biệt thự Chateau, Phú Mỹ Hưng, Quận 7",
      bookingDate: "04/11/2026",
      timeRange: "08:00 - 12:00",
      totalHours: 4,
      earnings: 480000,
      skillsRequested: ["Chăm sóc dinh dưỡng", "Dạy đàn Piano cơ bản"],
      status: "ACCEPTED"
    }
  ]);

  const handleAccept = (id: number) => {
    setRequests(
      requests.map((r) => (r.id === id ? { ...r, status: "ACCEPTED" } : r))
    );
  };

  const handleConfirmReject = () => {
    if (!rejectingRequest) return;
    setRequests(
      requests.map((r) =>
        r.id === rejectingRequest.id ? { ...r, status: "REJECTED" } : r
      )
    );
    setRejectingRequest(null);
  };

  const filteredRequests = requests.filter((r) => {
    if (activeTab === "PENDING") return r.status === "PENDING";
    if (activeTab === "ACCEPTED") return r.status === "ACCEPTED";
    return true;
  });

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-5xl">
        {/* Header */}
        <div className="pb-6 border-b border-slate-200">
          <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
            <ClipboardList className="w-3.5 h-3.5 text-teal-600" />
            Phân hệ Người giữ trẻ
          </div>
          <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
            Quản Lý Yêu Cầu Đặt Lịch
          </h1>
          <p className="mt-1 text-base text-slate-600">
            Xem xét chi tiết thời gian, địa chỉ và đặc điểm của bé trước khi chấp nhận hoặc từ chối ca làm.
          </p>
        </div>

        {/* Tab chuyển đổi */}
        <div className="mt-6 flex items-center gap-2 border-b border-slate-200 pb-2">
          <button
            onClick={() => setActiveTab("PENDING")}
            className={`h-11 px-5 rounded-xl font-bold text-sm transition flex items-center gap-2 ${
              activeTab === "PENDING"
                ? "bg-teal-600 text-white shadow-xs"
                : "bg-white text-slate-600 hover:bg-slate-100"
            }`}
          >
            Chờ xác nhận
            <span className="w-5 h-5 rounded-full bg-white/20 text-xs flex items-center justify-center">
              {requests.filter((r) => r.status === "PENDING").length}
            </span>
          </button>

          <button
            onClick={() => setActiveTab("ACCEPTED")}
            className={`h-11 px-5 rounded-xl font-bold text-sm transition flex items-center gap-2 ${
              activeTab === "ACCEPTED"
                ? "bg-teal-600 text-white shadow-xs"
                : "bg-white text-slate-600 hover:bg-slate-100"
            }`}
          >
            Đã chấp nhận
            <span className="w-5 h-5 rounded-full bg-slate-100 text-slate-700 text-xs flex items-center justify-center">
              {requests.filter((r) => r.status === "ACCEPTED").length}
            </span>
          </button>

          <button
            onClick={() => setActiveTab("ALL")}
            className={`h-11 px-5 rounded-xl font-bold text-sm transition ${
              activeTab === "ALL"
                ? "bg-teal-600 text-white shadow-xs"
                : "bg-white text-slate-600 hover:bg-slate-100"
            }`}
          >
            Tất cả đơn
          </button>
        </div>

        {/* Danh sách yêu cầu */}
        <div className="mt-6 space-y-6">
          {filteredRequests.length === 0 ? (
            <div className="rounded-3xl bg-white p-12 border border-slate-200 text-center">
              <p className="text-base font-bold text-slate-700">
                Hiện không có yêu cầu nào trong mục này.
              </p>
            </div>
          ) : (
            filteredRequests.map((req) => (
              <div
                key={req.id}
                className="rounded-3xl bg-white border border-slate-200 p-6 sm:p-7 shadow-xs hover:shadow-md transition space-y-5"
              >
                {/* Header thẻ: Phụ huynh, Bé, Ngày giờ & Thù lao */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                  <div className="flex items-center gap-4">
                    <div className="w-14 h-14 rounded-2xl bg-teal-50 border border-teal-200 flex items-center justify-center text-3xl shrink-0">
                      {req.childAvatar}
                    </div>
                    <div>
                      <div className="flex items-center gap-2">
                        <h2 className="text-xl font-bold text-slate-900">
                          {req.childName}
                        </h2>
                        <span className="text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md font-semibold">
                          {req.childAge} tuổi
                        </span>
                      </div>
                      <p className="text-sm text-slate-500 mt-0.5">
                        Phụ huynh: <strong className="text-slate-700">{req.parentName}</strong>
                      </p>
                    </div>
                  </div>

                  <div className="text-left sm:text-right">
                    <span className="text-xs font-semibold text-slate-400 block uppercase">
                      Thù lao thực nhận:
                    </span>
                    <span className="text-2xl font-black text-emerald-600">
                      {req.earnings.toLocaleString("vi-VN")} đ
                    </span>
                    <span className="text-xs text-slate-500 block">
                      ({req.totalHours} giờ làm việc)
                    </span>
                  </div>
                </div>

                {/* Chi tiết ca làm & Cảnh báo an toàn dị ứng */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                  <div className="space-y-2">
                    <div className="flex items-center gap-2 text-slate-700 font-medium">
                      <Clock className="w-4 h-4 text-teal-600 shrink-0" />
                      <span>
                        Thời gian: <strong>{req.timeRange}</strong> (Ngày <strong>{req.bookingDate}</strong>)
                      </span>
                    </div>

                    <div className="flex items-start gap-2 text-slate-700 font-medium">
                      <MapPin className="w-4 h-4 text-slate-400 shrink-0 mt-0.5" />
                      <span>{req.address}</span>
                    </div>

                    <div className="pt-2 flex flex-wrap gap-1.5">
                      {req.skillsRequested.map((s) => (
                        <span
                          key={s}
                          className="px-2.5 py-1 rounded-lg text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200"
                        >
                          {s}
                        </span>
                      ))}
                    </div>
                  </div>

                  {/* Cảnh báo dị ứng nổi bật chuẩn quy định an toàn */}
                  <div className="rounded-2xl bg-rose-50 border border-rose-200 p-4 space-y-1">
                    <span className="text-xs font-bold uppercase text-rose-800 flex items-center gap-1.5">
                      <AlertCircle className="w-4 h-4 text-rose-600" />
                      Lưu ý an toàn sức khỏe của bé
                    </span>
                    <p className="text-sm font-semibold text-rose-950">
                      {req.allergyNotice}
                    </p>
                  </div>
                </div>

                {/* Các nút hành động đạt chuẩn h-12 */}
                <div className="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                  <Link
                    href={`/caregiver/parent-child/${req.id}`}
                    className="h-11 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center gap-1.5 transition"
                  >
                    <Eye className="w-4 h-4 text-teal-600" />
                    Xem Chi Tiết Hồ Sơ Bé & Nhà
                  </Link>

                  {req.status === "PENDING" ? (
                    <div className="flex items-center gap-3">
                      <button
                        type="button"
                        onClick={() => setRejectingRequest(req)}
                        className="h-12 px-5 rounded-xl border-2 border-slate-200 hover:border-rose-300 hover:bg-rose-50 text-rose-600 font-bold text-sm transition"
                      >
                        Từ Chối
                      </button>

                      <button
                        type="button"
                        onClick={() => handleAccept(req.id)}
                        className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-xs hover:shadow transition flex items-center gap-2"
                      >
                        <CheckCircle2 className="w-5 h-5" />
                        Chấp Nhận Ca Làm
                      </button>
                    </div>
                  ) : req.status === "ACCEPTED" ? (
                    <span className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
                      <CheckCircle2 className="w-4 h-4 text-emerald-600" />
                      Đã chấp nhận ca • Đang chờ đến ngày làm việc
                    </span>
                  ) : (
                    <span className="text-xs text-rose-600 font-bold">
                      Đã từ chối đơn này
                    </span>
                  )}
                </div>
              </div>
            ))
          )}
        </div>

        {/* Modal từ chối yêu cầu kèm lý do */}
        {rejectingRequest && (
          <div className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="relative max-w-md w-full bg-white rounded-3xl p-6 sm:p-7 shadow-2xl space-y-4">
              <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 className="font-bold text-lg text-slate-900">
                  Xác nhận từ chối ca làm
                </h3>
                <button
                  type="button"
                  aria-label="Đóng cửa sổ"
                  onClick={() => setRejectingRequest(null)}
                  className="p-1 rounded-lg hover:bg-slate-100 text-slate-400"
                >
                  <X className="w-5 h-5" />
                </button>
              </div>

              <p className="text-sm text-slate-600">
                Vui lòng chọn lý do từ chối để hệ thống gửi thông báo lịch thiệp đến phụ huynh <strong>{rejectingRequest.parentName}</strong>:
              </p>

              <div className="space-y-2">
                {[
                  "Bận việc gia đình đột xuất",
                  "Khoảng cách địa lý quá xa so với dự kiến",
                  "Thời gian trùng với một lịch hẹn khác",
                  "Kỹ năng yêu cầu vượt ngoài khả năng chuyên môn"
                ].map((reason) => (
                  <label
                    key={reason}
                    className="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer text-sm font-medium text-slate-800"
                  >
                    <input
                      type="radio"
                      name="rejectReason"
                      checked={rejectReason === reason}
                      onChange={() => setRejectReason(reason)}
                      className="accent-rose-600 w-4 h-4"
                    />
                    <span>{reason}</span>
                  </label>
                ))}
              </div>

              <div className="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <button
                  type="button"
                  onClick={() => setRejectingRequest(null)}
                  className="h-11 px-5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm"
                >
                  Giữ lại ca này
                </button>
                <button
                  type="button"
                  onClick={handleConfirmReject}
                  className="h-11 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow-xs"
                >
                  Xác nhận từ chối
                </button>
              </div>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}

