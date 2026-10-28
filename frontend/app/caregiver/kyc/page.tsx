"use client";

import { useState } from "react";
import Link from "next/link";
import {
  ShieldCheck,
  Upload,
  CheckCircle2,
  AlertTriangle,
  FileText,
  UserCheck,
  CreditCard,
  Award,
  Clock,
  Check,
  Camera,
  Info
} from "lucide-react";

export default function CaregiverKycPage() {
  const [role, setRole] = useState("MAM_NON");
  const [idFrontUploaded, setIdFrontUploaded] = useState(true);
  const [idBackUploaded, setIdBackUploaded] = useState(true);
  const [degreeUploaded, setDegreeUploaded] = useState(true);
  const [status, setStatus] = useState<"PENDING" | "VERIFIED">("VERIFIED");
  const [showToast, setShowToast] = useState(false);

  const roles = [
    {
      id: "MAM_NON",
      title: "Chuyên giữ trẻ mầm non",
      desc: "Chăm sóc bé 0 - 6 tuổi, ăn dặm, vệ sinh, dỗ dành và kích hoạt ngôn ngữ."
    },
    {
      id: "GIA_SU_TIEU_HOC",
      title: "Gia sư tiểu học kèm bài",
      desc: "Kèm toán, tiếng Việt, rèn chữ đẹp và phương pháp tự học."
    },
    {
      id: "THE_CHAT_BOI_LOI",
      title: "Huấn luyện viên Thể chất / Bơi lội",
      desc: "Dạy bơi lội an toàn chống đuối nước, phát triển chiều cao và phản xạ."
    },
    {
      id: "NANG_KHIEU_AM_NHAC",
      title: "Gia sư năng khiếu (Piano / Vẽ)",
      desc: "Dạy đàn piano, organ, vẽ tranh sáng tạo và thẩm mỹ nghệ thuật."
    }
  ];

  const handleSaveKyc = (e: React.FormEvent) => {
    e.preventDefault();
    setShowToast(true);
    setTimeout(() => setShowToast(false), 3500);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-4xl">
        {/* Toast thông báo lưu */}
        {showToast && (
          <div className="mb-6 rounded-2xl bg-teal-600 p-4 text-white shadow-md flex items-center justify-between">
            <div className="flex items-center gap-3">
              <CheckCircle2 className="w-6 h-6 text-white shrink-0" />
              <span className="font-semibold text-base">
                Hồ sơ chuyên môn & KYC đã được tải lên thành công và gửi tới ban kiểm duyệt!
              </span>
            </div>
          </div>
        )}

        {/* Tiêu đề trang & Trạng thái KYC */}
        <div className="pb-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold mb-2 border border-blue-200">
              <ShieldCheck className="w-3.5 h-3.5 text-blue-600" />
              Quy trình xác thực danh tính & Bằng cấp
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Đăng Ký Chuyên Môn & Xác Thực KYC
            </h1>
            <p className="mt-1 text-base text-slate-600">
              Để nhận lịch và hiển thị trên bộ lọc tìm kiếm của Phụ huynh, người giữ trẻ cần hoàn tất xác minh 3 bước bên dưới.
            </p>
          </div>

          {/* Trạng thái duyệt hồ sơ */}
          <div>
            {status === "VERIFIED" ? (
              <div className="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-blue-50 text-blue-700 border border-blue-200 text-sm font-bold shadow-xs">
                <ShieldCheck className="w-5 h-5 text-blue-600" />
                Đã Cấp Tích Xanh KYC
              </div>
            ) : (
              <div className="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-amber-50 text-amber-800 border border-amber-200 text-sm font-bold">
                <Clock className="w-5 h-5 text-amber-600 animate-spin" />
                Đang chờ Admin duyệt (24h)
              </div>
            )}
          </div>
        </div>

        <form onSubmit={handleSaveKyc} className="mt-8 space-y-8">
          {/* KHỐI 1: TẢI ẢNH CCCD 2 MẶT */}
          <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5">
            <div className="flex items-center gap-3 pb-3 border-b border-slate-100">
              <div className="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold">
                1
              </div>
              <div>
                <h2 className="text-xl font-bold text-slate-900">
                  Ảnh chụp Căn Cước Công Dân (CCCD 2 mặt)
                </h2>
                <p className="text-xs text-slate-500">
                  Đặt thẻ ngay ngắn trên mặt phẳng tối màu, đảm bảo rõ 4 góc, không chói lóa sáng hay che khuất chữ.
                </p>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
              {/* Mặt trước */}
              <div className="space-y-2">
                <span className="block text-sm font-bold text-slate-800">
                  Mặt trước CCCD <span className="text-rose-500">*</span>
                </span>
                <div
                  onClick={() => setIdFrontUploaded(!idFrontUploaded)}
                  className={`h-48 rounded-2xl border-2 border-dashed flex flex-col items-center justify-center p-4 cursor-pointer transition ${
                    idFrontUploaded
                      ? "bg-teal-50/50 border-teal-500 text-teal-800"
                      : "bg-slate-50 border-slate-300 hover:border-teal-400 text-slate-600"
                  }`}
                >
                  {idFrontUploaded ? (
                    <>
                      <CheckCircle2 className="w-10 h-10 text-teal-600 mb-2" />
                      <span className="font-bold text-sm">Đã tải ảnh mặt trước CCCD</span>
                      <span className="text-xs text-slate-500 mt-1">cccd_front_verified.jpg (Nhấp để thay thế)</span>
                    </>
                  ) : (
                    <>
                      <Camera className="w-8 h-8 text-slate-400 mb-2" />
                      <span className="font-semibold text-sm">Chụp hoặc Tải ảnh mặt trước</span>
                      <span className="text-xs text-slate-400 mt-1">Hỗ trợ JPG, PNG (tối đa 5MB)</span>
                    </>
                  )}
                </div>
              </div>

              {/* Mặt sau */}
              <div className="space-y-2">
                <span className="block text-sm font-bold text-slate-800">
                  Mặt sau CCCD <span className="text-rose-500">*</span>
                </span>
                <div
                  onClick={() => setIdBackUploaded(!idBackUploaded)}
                  className={`h-48 rounded-2xl border-2 border-dashed flex flex-col items-center justify-center p-4 cursor-pointer transition ${
                    idBackUploaded
                      ? "bg-teal-50/50 border-teal-500 text-teal-800"
                      : "bg-slate-50 border-slate-300 hover:border-teal-400 text-slate-600"
                  }`}
                >
                  {idBackUploaded ? (
                    <>
                      <CheckCircle2 className="w-10 h-10 text-teal-600 mb-2" />
                      <span className="font-bold text-sm">Đã tải ảnh mặt sau CCCD</span>
                      <span className="text-xs text-slate-500 mt-1">cccd_back_verified.jpg (Nhấp để thay thế)</span>
                    </>
                  ) : (
                    <>
                      <Camera className="w-8 h-8 text-slate-400 mb-2" />
                      <span className="font-semibold text-sm">Chụp hoặc Tải ảnh mặt sau</span>
                      <span className="text-xs text-slate-400 mt-1">Hỗ trợ JPG, PNG (tối đa 5MB)</span>
                    </>
                  )}
                </div>
              </div>
            </div>
          </div>

          {/* KHỐI 2: LỰA CHỌN VAI TRÒ CHUYÊN MÔN */}
          <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5">
            <div className="flex items-center gap-3 pb-3 border-b border-slate-100">
              <div className="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold">
                2
              </div>
              <div>
                <h2 className="text-xl font-bold text-slate-900">
                  Lựa chọn vai trò chuyên môn chính
                </h2>
                <p className="text-xs text-slate-500">
                  Hệ thống sẽ gắn thẻ năng lực tương ứng để phụ huynh tìm kiếm đúng nhu cầu.
                </p>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              {roles.map((r) => {
                const isSelected = role === r.id;
                return (
                  <div
                    key={r.id}
                    onClick={() => setRole(r.id)}
                    className={`p-5 rounded-2xl border-2 cursor-pointer transition-all flex flex-col justify-between ${
                      isSelected
                        ? "bg-teal-50/80 border-teal-600 shadow-xs"
                        : "bg-slate-50 border-slate-200 hover:border-slate-300"
                    }`}
                  >
                    <div>
                      <div className="flex items-center justify-between mb-2">
                        <h3 className="font-bold text-base text-slate-900">
                          {r.title}
                        </h3>
                        <div
                          className={`w-5 h-5 rounded-full border-2 flex items-center justify-center ${
                            isSelected
                              ? "border-teal-600 bg-teal-600 text-white"
                              : "border-slate-300"
                          }`}
                        >
                          {isSelected && <Check className="w-3 h-3 stroke-[3]" />}
                        </div>
                      </div>
                      <p className="text-xs text-slate-600 leading-relaxed">
                        {r.desc}
                      </p>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          {/* KHỐI 3: VĂN BẰNG & CHỨNG CHỈ NGHỀ */}
          <div className="rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs space-y-5">
            <div className="flex items-center gap-3 pb-3 border-b border-slate-100">
              <div className="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold">
                3
              </div>
              <div>
                <h2 className="text-xl font-bold text-slate-900">
                  Văn bằng đại học & Chứng chỉ sơ cấp cứu nhi khoa
                </h2>
                <p className="text-xs text-slate-500">
                  Đính kèm file PDF hoặc ảnh chụp bằng tốt nghiệp sư phạm, chứng chỉ CPR/sơ cứu, ngoại ngữ.
                </p>
              </div>
            </div>

            <div className="space-y-4">
              <div className="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <div className="flex items-center gap-3">
                  <Award className="w-6 h-6 text-teal-600" />
                  <div>
                    <span className="font-bold text-sm text-slate-900 block">
                      Bang_Cu_Nhan_Su_Pham_Mam_Non_DHSP.pdf
                    </span>
                    <span className="text-xs text-slate-500">
                      Tải lên lúc 14:20 ngày 25/10/2026 • 2.4 MB
                    </span>
                  </div>
                </div>
                <span className="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                  ✓ Đã kiểm duyệt
                </span>
              </div>

              <div className="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <div className="flex items-center gap-3">
                  <FileText className="w-6 h-6 text-teal-600" />
                  <div>
                    <span className="font-bold text-sm text-slate-900 block">
                      Chung_Chi_So_Cap_Cuu_Nhi_Khoa_CPR_2024.jpg
                    </span>
                    <span className="text-xs text-slate-500">
                      Tải lên lúc 14:22 ngày 25/10/2026 • 1.8 MB
                    </span>
                  </div>
                </div>
                <span className="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                  ✓ Đã kiểm duyệt
                </span>
              </div>

              {/* Nút thêm chứng chỉ */}
              <button
                type="button"
                className="w-full h-12 rounded-xl border-2 border-dashed border-teal-600 text-teal-700 hover:bg-teal-50 font-bold text-sm flex items-center justify-center gap-2 transition"
              >
                <Upload className="w-4 h-4" />
                + Tải thêm văn bằng / chứng chỉ mới
              </button>
            </div>
          </div>

          {/* Nút Lưu & Gửi duyệt đạt chuẩn h-12 */}
          <div className="flex items-center justify-between pt-4">
            <Link
              href="/caregiver/requests"
              className="h-12 px-6 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-base transition flex items-center"
            >
              Về Trang Quản Lý Đơn
            </Link>

            <button
              type="submit"
              className="h-14 px-8 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm hover:shadow transition flex items-center gap-2"
            >
              <CheckCircle2 className="w-5 h-5" />
              Lưu & Cập Nhật Hồ Sơ Chuyên Môn
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

