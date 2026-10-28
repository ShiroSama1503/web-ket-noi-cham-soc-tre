"use client";

import { useState } from "react";

const mockIncome = {
  thisMonth: 8640000,
  completedJobs: 18,
  pendingAmount: 1200000,
  weeklyData: [
    { week: "T1", amount: 1200000 },
    { week: "T2", amount: 2400000 },
    { week: "T3", amount: 1800000 },
    { week: "T4", amount: 3240000 },
  ],
};

interface Transaction {
  id: string;
  date: string;
  childName: string;
  parentName: string;
  hours: number;
  hourlyRate: number;
  platformFee: number;
  netAmount: number;
  status: "paid" | "processing";
}

const mockTransactions: Transaction[] = [
  {
    id: "TX001",
    date: "2025-11-12",
    childName: "Bé Khánh My",
    parentName: "Chị Phạm Thu Hà",
    hours: 4,
    hourlyRate: 120000,
    platformFee: 48000,
    netAmount: 432000,
    status: "paid",
  },
  {
    id: "TX002",
    date: "2025-11-08",
    childName: "Bé Minh Anh",
    parentName: "Chị Nguyễn Thị Lan",
    hours: 9,
    hourlyRate: 120000,
    platformFee: 108000,
    netAmount: 972000,
    status: "paid",
  },
  {
    id: "TX003",
    date: "2025-11-05",
    childName: "Bé Tuấn Anh",
    parentName: "Chị Lê Thị Bích",
    hours: 9,
    hourlyRate: 120000,
    platformFee: 108000,
    netAmount: 972000,
    status: "paid",
  },
  {
    id: "TX004",
    date: "2025-11-15",
    childName: "Bé Minh Anh",
    parentName: "Chị Nguyễn Thị Lan",
    hours: 9,
    hourlyRate: 120000,
    platformFee: 108000,
    netAmount: 972000,
    status: "processing",
  },
];

const formatCurrency = (amount: number) =>
  new Intl.NumberFormat("vi-VN").format(amount) + "đ";

const formatDate = (dateStr: string) =>
  new Date(dateStr).toLocaleDateString("vi-VN", {
    day: "numeric",
    month: "numeric",
    year: "numeric",
  });

export default function CaregiverIncomePage() {
  const [transactions] = useState<Transaction[]>(mockTransactions);
  const maxWeekly = Math.max(...mockIncome.weeklyData.map((d) => d.amount));

  return (
    <div className="animate-fade-in-up">
      {/* Header */}
      <div className="mb-8">
        <h1 className="text-3xl font-bold text-slate-900">Thu Nhập & Giao Dịch</h1>
        <p className="text-slate-500 mt-1">Theo dõi thu nhập và lịch sử các ca làm việc của bạn</p>
      </div>

      {/* KPI Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        {/* Total income */}
        <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
          <div className="flex items-center gap-3 mb-4">
            <div className="w-12 h-12 rounded-2xl bg-green-100 flex items-center justify-center">
              <svg className="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <span className="text-base font-medium text-slate-600">Thu nhập tháng này</span>
          </div>
          <div className="text-3xl font-bold text-green-600">
            {formatCurrency(mockIncome.thisMonth)}
          </div>
          <div className="text-sm text-slate-400 mt-1">Tháng 11/2025</div>
        </div>

        {/* Completed jobs */}
        <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
          <div className="flex items-center gap-3 mb-4">
            <div className="w-12 h-12 rounded-2xl bg-teal-100 flex items-center justify-center">
              <svg className="w-6 h-6 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
              </svg>
            </div>
            <span className="text-base font-medium text-slate-600">Ca đã hoàn thành</span>
          </div>
          <div className="text-3xl font-bold text-slate-800">{mockIncome.completedJobs}</div>
          <div className="text-sm text-slate-400 mt-1">Tháng này</div>
        </div>

        {/* Pending */}
        <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
          <div className="flex items-center gap-3 mb-4">
            <div className="w-12 h-12 rounded-2xl bg-orange-100 flex items-center justify-center">
              <svg className="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <span className="text-base font-medium text-slate-600">Đang chờ đối soát</span>
          </div>
          <div className="text-3xl font-bold text-orange-600">
            {formatCurrency(mockIncome.pendingAmount)}
          </div>
          <div className="text-sm text-slate-400 mt-1">Sẽ quyết toán trong 3-5 ngày</div>
        </div>
      </div>

      {/* Weekly Bar Chart */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 mb-8">
        <h2 className="text-xl font-bold text-slate-900 mb-6">Doanh thu theo tuần</h2>
        <div className="flex items-end gap-4 h-40">
          {mockIncome.weeklyData.map((week) => {
            const height = Math.round((week.amount / maxWeekly) * 100);
            return (
              <div key={week.week} className="flex-1 flex flex-col items-center gap-2">
                <span className="text-xs font-semibold text-teal-600">
                  {formatCurrency(week.amount).replace("đ", "")}đ
                </span>
                <div className="w-full relative">
                  <div
                    className="w-full rounded-t-xl bg-gradient-to-t from-teal-600 to-teal-400 transition-all duration-500"
                    style={{ height: `${height * 1.2}px` }}
                  ></div>
                </div>
                <span className="text-sm font-semibold text-slate-600">{week.week}</span>
              </div>
            );
          })}
        </div>
      </div>

      {/* Transaction Table */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div className="px-8 py-6 border-b border-slate-100">
          <h2 className="text-xl font-bold text-slate-900">Lịch sử ca làm việc</h2>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full min-w-[640px]">
            <thead className="bg-slate-50 border-b border-slate-200">
              <tr>
                {["Ngày", "Bé / Phụ huynh", "Số giờ", "Thù lao gộp", "Phí nền tảng (10%)", "Thực nhận", "Trạng thái"].map((col) => (
                  <th
                    key={col}
                    className="py-3 px-4 text-left text-sm font-semibold text-slate-600"
                  >
                    {col}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {transactions.map((tx) => (
                <tr
                  key={tx.id}
                  className="border-b border-slate-100 last:border-0 hover:bg-slate-50 transition-colors"
                >
                  <td className="py-4 px-4 text-sm text-slate-600 whitespace-nowrap">
                    {formatDate(tx.date)}
                  </td>
                  <td className="py-4 px-4">
                    <p className="font-semibold text-slate-800 text-sm">{tx.childName}</p>
                    <p className="text-slate-500 text-xs">{tx.parentName}</p>
                  </td>
                  <td className="py-4 px-4 text-sm font-medium text-slate-700">
                    {tx.hours}h
                  </td>
                  <td className="py-4 px-4 text-sm text-slate-700 whitespace-nowrap">
                    {formatCurrency(tx.hours * tx.hourlyRate)}
                  </td>
                  <td className="py-4 px-4 text-sm text-rose-600 whitespace-nowrap">
                    -{formatCurrency(tx.platformFee)}
                  </td>
                  <td className="py-4 px-4">
                    <span className="font-bold text-green-600 text-base whitespace-nowrap">
                      {formatCurrency(tx.netAmount)}
                    </span>
                  </td>
                  <td className="py-4 px-4">
                    {tx.status === "paid" ? (
                      <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                        ✓ Đã quyết toán
                      </span>
                    ) : (
                      <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                        ⏳ Đang xử lý
                      </span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
