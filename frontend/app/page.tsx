import Link from "next/link";

export default function HomePage() {
  return (
    <main className="min-h-screen bg-gradient-to-b from-teal-50 via-white to-slate-50 flex flex-col items-center justify-center p-8">
      {/* Logo */}
      <div className="w-20 h-20 rounded-3xl bg-teal-600 flex items-center justify-center shadow-xl mb-6">
        <svg className="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
        </svg>
      </div>

      <h1 className="text-4xl font-extrabold text-slate-900 text-center mb-2">BéYêu</h1>
      <p className="text-xl text-slate-500 text-center mb-12 max-w-md">
        Hệ thống kết nối Phụ huynh & Người giữ trẻ uy tín, an toàn tại TP.HCM
      </p>

      {/* Role Selection Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-6 w-full max-w-2xl">
        <Link
          href="/caregiver/profile"
          id="goto-caregiver"
          className="group bg-white rounded-3xl border-2 border-slate-200 shadow-sm hover:border-teal-400 hover:shadow-lg transition-all duration-200 p-8 flex flex-col items-center text-center"
        >
          <div className="w-16 h-16 rounded-2xl bg-teal-100 group-hover:bg-teal-200 transition-colors flex items-center justify-center mb-4">
            <span className="text-4xl">👩‍🍼</span>
          </div>
          <h2 className="text-xl font-bold text-slate-900 mb-1">Người giữ trẻ</h2>
          <p className="text-slate-500 text-sm">Quản lý hồ sơ, lịch làm việc và nhật ký chăm sóc bé</p>
          <span className="mt-4 px-5 py-2 rounded-xl bg-teal-600 text-white font-semibold text-sm group-hover:bg-teal-700 transition-colors">
            Vào trang Người giữ trẻ →
          </span>
        </Link>

        <div className="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-8 flex flex-col items-center text-center opacity-60 cursor-not-allowed">
          <div className="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-4">
            <span className="text-4xl">👨‍👩‍👧</span>
          </div>
          <h2 className="text-xl font-bold text-slate-700 mb-1">Phụ huynh</h2>
          <p className="text-slate-400 text-sm">Tìm kiếm và đặt lịch người giữ trẻ phù hợp</p>
          <span className="mt-4 px-5 py-2 rounded-xl bg-slate-100 text-slate-500 font-semibold text-sm">
            Sắp ra mắt
          </span>
        </div>
      </div>

      <p className="mt-8 text-sm text-slate-400">
        © 2025 BéYêu — An toàn, uy tín, tận tâm
      </p>
    </main>
  );
}
