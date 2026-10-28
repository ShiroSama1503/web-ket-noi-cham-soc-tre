"use client";

import { useState } from "react";
import Link from "next/link";
import {
  TrendingUp,
  DollarSign,
  CalendarCheck,
  CreditCard,
  ArrowUpRight,
  Download,
  CheckCircle2,
  Clock,
  Wallet,
  ShieldCheck,
  ChevronRight
} from "lucide-react";

interface Transaction {
  id: string;
  date: string;
  childName: string;
  parentName: string;
  hours: number;
  grossAmount: number;
  platformFee: number;
  netEarnings: number;
  status: "SETTLED" | "PROCESSING";
}

export default function CaregiverEarningsPage() {
  const [selectedMonth, setSelectedMonth] = useState("Tháng 10/2026");
  const [showWithdrawModal, setShowWithdrawModal] = useState(false);
  const [withdrawSuccess, setWithdrawSuccess] = useState(false);

  // KPI statistics
  const monthlyTotal = 8640000;
  const completedJobs = 18;
  const availableBalance = 3840000;
  const pendingDeposit = 1440000;

  // Weekly breakdown
  const weeklyData = [
    { week: "Tuần 1 (01 - 07/10)", amount: 1920000, height: "45%" },
    { week: "Tuần 2 (08 - 14/10)", amount: 2400000, height: "60%" },
    { week: "Tuần 3 (15 - 21/10)", amount: 1920000, height: "45%" },
    { week: "Tuần 4 (22 - 28/10)", amount: 2400000, height: "60%" }
  ];

  // Transaction history
  const transactions: Transaction[] = [
    {
      id: "MN-TX-8821",
      date: "28/10/2026",
      childName: "Nguyễn Gia Hưng (Bé Bắp)",
      parentName: "Trần Thị Hạnh",
      hours: 4,
      grossAmount: 480000,
      platformFee: 0,
      netEarnings: 480000,
      status: "SETTLED"
    },
    {
      id: "MN-TX-8819",
      date: "26/10/2026",
      childName: "Phạm Minh Tin (Bé Tin)",
      parentName: "Lê Bảo Trâm",
      hours: 4,
      grossAmount: 480000,
      platformFee: 0,
      netEarnings: 480000,
      status: "SETTLED"
    },
    {
      id: "MN-TX-8815",
      date: "24/10/2026",
      childName: "Nguyễn Gia Hưng (Bé Bắp)",
      parentName: "Trần Thị Hạnh",
      hours: 4,
      grossAmount: 480000,
      platformFee: 0,
      netEarnings: 480000,
      status: "SETTLED"
    },
    {
      id: "MN-TX-8809",
      date: "22/10/2026",
      childName: "Vũ Hải An (Bé Ken)",
      parentName: "Nguyễn Thu Thảo",
      hours: 5,
      grossAmount: 600000,
      platformFee: 0,
      netEarnings: 600000,
      status: "SETTLED"
    },
    {
      id: "MN-TX-8802",
      date: "20/10/2026",
      childName: "Nguyễn Gia Hưng (Bé Bắp)",
      parentName: "Trần Thị Hạnh",
      hours: 4,
      grossAmount: 480000,
      platformFee: 0,
      netEarnings: 480000,
      status: "PROCESSING"
    }
  ];

  const handleWithdraw = (e: React.FormEvent) => {
    e.preventDefault();
    setWithdrawSuccess(true);
    setTimeout(() => {
      setWithdrawSuccess(false);
      setShowWithdrawModal(false);
    }, 2500);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-6xl">
        {/* Header & Nút Rút Tiền */}
        <div className="pb-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-semibold mb-2 border border-emerald-200">
              <TrendingUp className="w-3.5 h-3.5 text-emerald-600" />
              Minh bạch tài chính & Quyết toán ca làm
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Quản Lý Thu Nhập & Doanh Thu
            </h1>
            <p className="mt-1 text-base text-slate-600">
              Theo dõi chi tiết số tiền đã nhận sau mỗi ca làm việc và yêu cầu rút về tài khoản ngân hàng.
            </p>
          </div>

          <button
            onClick={() => setShowWithdrawModal(true)}
            className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm hover:shadow transition flex items-center gap-2 shrink-0"
          >
            <Wallet className="w-5 h-5" />
            Rút Tiền Về Ngân Hàng
          </button>
        </div>

        {/* 3 THẺ CHỈ SỐ KPI CHUẨN THIẾT KẾ M2.6 */}
        <div className="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
          {/* KPI 1: Thu nhập tháng */}
          <div className="rounded-3xl bg-white p-6 sm:p-7 border border-slate-200 shadow-xs flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between text-slate-500 mb-2">
                <span className="text-xs uppercase font-bold tracking-wider">
                  Tổng thu nhập tháng này
                </span>
                <span className="p-2 rounded-xl bg-emerald-50 text-emerald-700">
                  <TrendingUp className="w-5 h-5" />
                </span>
              </div>
              <div className="text-3xl sm:text-4xl font-black text-emerald-600">
                {monthlyTotal.toLocaleString("vi-VN")}{" "}
                <span className="text-base font-bold text-slate-500">VND</span>
              </div>
            </div>
            <p className="mt-4 text-xs text-slate-500 flex items-center gap-1">
              <span className="text-emerald-700 font-bold">↑ 18.5%</span> so với tháng trước
            </p>
          </div>

          {/* KPI 2: Số ca làm hoàn thành */}
          <div className="rounded-3xl bg-white p-6 sm:p-7 border border-slate-200 shadow-xs flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between text-slate-500 mb-2">
                <span className="text-xs uppercase font-bold tracking-wider">
                  Ca làm đã hoàn thành
                </span>
                <span className="p-2 rounded-xl bg-teal-50 text-teal-700">
                  <CalendarCheck className="w-5 h-5" />
                </span>
              </div>
              <div className="text-3xl sm:text-4xl font-black text-slate-900">
                {completedJobs}{" "}
                <span className="text-base font-bold text-slate-500">ca làm</span>
              </div>
            </div>
            <p className="mt-4 text-xs text-slate-500">
              Đánh giá trung bình: <strong className="text-amber-500 font-bold">4.9 ★</strong> (Không có ca nào bị hủy)
            </p>
          </div>

          {/* KPI 3: Số dư khả dụng & Chờ đối soát */}
          <div className="rounded-3xl bg-white p-6 sm:p-7 border border-slate-200 shadow-xs flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between text-slate-500 mb-2">
                <span className="text-xs uppercase font-bold tracking-wider">
                  Số dư khả dụng rút
                </span>
                <span className="p-2 rounded-xl bg-orange-50 text-orange-700">
                  <Wallet className="w-5 h-5" />
                </span>
              </div>
              <div className="text-3xl sm:text-4xl font-black text-orange-600">
                {availableBalance.toLocaleString("vi-VN")}{" "}
                <span className="text-base font-bold text-slate-500">VND</span>
              </div>
            </div>
            <p className="mt-4 text-xs text-slate-500">
              Đang chờ phụ huynh xác nhận cọc: <strong>{pendingDeposit.toLocaleString("vi-VN")} đ</strong>
            </p>
          </div>
        </div>

        {/* BIỂU ĐỒ DOANH THU THEO TUẦN TRỰC QUAN */}
        <div className="mt-8 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
          <div className="flex items-center justify-between pb-6 border-b border-slate-100">
            <div>
              <h2 className="text-xl font-bold text-slate-900">
                Biểu đồ doanh thu theo tuần (Tháng 10/2026)
              </h2>
              <p className="text-xs text-slate-500 mt-0.5">
                Thu nhập trung bình mỗi tuần đạt khoảng 2.160.000 đ
              </p>
            </div>
            <span className="text-xs font-bold text-teal-800 bg-teal-50 px-3 py-1.5 rounded-full border border-teal-200">
              Miễn phí 100% phí hoa hồng giai đoạn ra mắt
            </span>
          </div>

          <div className="mt-8 grid grid-cols-4 gap-4 sm:gap-8 h-64 items-end pt-8 pb-4">
            {weeklyData.map((w, idx) => (
              <div
                key={idx}
                className="flex flex-col items-center h-full justify-end group"
              >
                <span className="text-xs font-bold text-slate-700 mb-2 opacity-0 group-hover:opacity-100 transition-opacity">
                  {w.amount.toLocaleString("vi-VN")} đ
                </span>
                <div
                  style={{ height: w.height }}
                  className="w-full max-w-[70px] bg-teal-600 group-hover:bg-teal-700 rounded-2xl transition-all shadow-xs relative"
                />
                <span className="text-xs font-semibold text-slate-600 mt-3 text-center">
                  {w.week}
                </span>
              </div>
            ))}
          </div>
        </div>

        {/* BẢNG LỊCH SỬ GIAO DỊCH & QUYẾT TOÁN CA LÀM */}
        <div className="mt-8 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
          <div className="flex items-center justify-between pb-6 border-b border-slate-100">
            <div>
              <h2 className="text-xl font-bold text-slate-900">
                Lịch sử ca làm & Quyết toán thù lao
              </h2>
              <p className="text-xs text-slate-500 mt-0.5">
                Tiền được cộng vào số dư ngay khi phụ huynh ký xác nhận kết thúc ca.
              </p>
            </div>

            <button
              type="button"
              className="h-10 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center gap-1.5 transition"
            >
              <Download className="w-4 h-4" />
              Xuất sao kê Excel
            </button>
          </div>

          <div className="mt-4 overflow-x-auto">
            <table className="w-full text-left text-sm text-slate-700">
              <thead className="border-b border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-600 uppercase">
                <tr>
                  <th className="py-3.5 px-4 rounded-l-xl">Mã ca / Ngày</th>
                  <th className="py-3.5 px-4">Bé & Phụ huynh</th>
                  <th className="py-3.5 px-4">Thời lượng</th>
                  <th className="py-3.5 px-4">Số tiền nhận</th>
                  <th className="py-3.5 px-4 rounded-r-xl">Trạng thái</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {transactions.map((tx) => (
                  <tr key={tx.id} className="hover:bg-slate-50/60 transition">
                    <td className="py-4 px-4">
                      <span className="font-mono font-bold text-slate-900 block">
                        {tx.id}
                      </span>
                      <span className="text-xs text-slate-400">{tx.date}</span>
                    </td>
                    <td className="py-4 px-4">
                      <span className="font-bold text-slate-900 block">
                        {tx.childName}
                      </span>
                      <span className="text-xs text-slate-500">
                        {tx.parentName}
                      </span>
                    </td>
                    <td className="py-4 px-4 font-semibold text-slate-800">
                      {tx.hours} giờ làm
                    </td>
                    <td className="py-4 px-4">
                      <span className="font-black text-emerald-600 text-base">
                        +{tx.netEarnings.toLocaleString("vi-VN")} đ
                      </span>
                    </td>
                    <td className="py-4 px-4">
                      {tx.status === "SETTLED" ? (
                        <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
                          <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                          Đã quyết toán
                        </span>
                      ) : (
                        <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold border border-amber-200">
                          <Clock className="w-3.5 h-3.5 text-amber-600" />
                          Đang xử lý cọc
                        </span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>

        {/* Modal Yêu Cầu Rút Tiền Về Ngân Hàng */}
        {showWithdrawModal && (
          <div className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div className="relative max-w-md w-full bg-white rounded-3xl p-6 sm:p-8 shadow-2xl space-y-5">
              {!withdrawSuccess ? (
                <>
                  <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 className="font-bold text-xl text-slate-900">
                      Rút tiền về tài khoản ngân hàng
                    </h3>
                    <button
                      type="button"
                      aria-label="Đóng cửa sổ"
                      onClick={() => setShowWithdrawModal(false)}
                      className="p-1 rounded-lg hover:bg-slate-100 text-slate-400"
                    >
                      ✕
                    </button>
                  </div>

                  <form onSubmit={handleWithdraw} className="space-y-4">
                    <div>
                      <span className="text-xs text-slate-500 block mb-1">
                        Số dư khả dụng hiện tại:
                      </span>
                      <span className="text-2xl font-black text-orange-600">
                        {availableBalance.toLocaleString("vi-VN")} đ
                      </span>
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-800 mb-1">
                        Số tiền muốn rút (VND):
                      </label>
                      <input
                        type="text"
                        defaultValue="3840000"
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 text-base font-bold text-slate-900 focus:border-teal-600"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-800 mb-1">
                        Ngân hàng nhận tiền:
                      </label>
                      <input
                        type="text"
                        readOnly
                        value="Vietcombank - 0071000123456 (NGUYEN THI THU HA)"
                        className="w-full h-12 px-4 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700"
                      />
                    </div>

                    <p className="text-xs text-slate-500 leading-relaxed">
                      Tiền sẽ được chuyển khoản 24/7 qua NAPAS trong vòng 15 phút sau khi bạn xác nhận.
                    </p>

                    <div className="pt-2 flex gap-3">
                      <button
                        type="button"
                        onClick={() => setShowWithdrawModal(false)}
                        className="flex-1 h-12 rounded-xl border border-slate-200 text-slate-700 font-bold text-sm"
                      >
                        Hủy
                      </button>
                      <button
                        type="submit"
                        className="flex-1 h-12 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-xs"
                      >
                        Xác Nhận Rút Tiền
                      </button>
                    </div>
                  </form>
                </>
              ) : (
                <div className="text-center py-6 space-y-3">
                  <div className="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-3xl">
                    ✓
                  </div>
                  <h3 className="font-extrabold text-xl text-slate-900">
                    Lệnh rút tiền đã gửi thành công!
                  </h3>
                  <p className="text-sm text-slate-600">
                    Ngân hàng đang tiến hành chuyển 3.840.000 đ vào tài khoản Vietcombank của bạn.
                  </p>
                </div>
              )}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}

