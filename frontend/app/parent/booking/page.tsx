"use client";

import { useState } from "react";
import Link from "next/link";
import {
  CalendarCheck,
  Baby,
  Clock,
  MapPin,
  ShieldCheck,
  CreditCard,
  QrCode,
  CheckCircle2,
  AlertCircle,
  ChevronRight,
  ChevronLeft,
  Info,
  DollarSign
} from "lucide-react";

export default function BookingPage() {
  const [step, setStep] = useState<1 | 2 | 3>(1);
  const [isSuccess, setIsSuccess] = useState(false);

  // Form states
  const [selectedChildId, setSelectedChildId] = useState<number>(1);
  const [bookingDate, setBookingDate] = useState("2026-11-02");
  const [startTime, setStartTime] = useState("08:30");
  const [endTime, setEndTime] = useState("12:30");
  const [address, setAddress] = useState(
    "123 Nguyễn Văn Hưởng, Phường Thảo Điền, TP. Thủ Đức, TP.HCM"
  );
  const [specialSkills, setSpecialSkills] = useState<string[]>([
    "Chăm sóc ăn dặm",
    "Tiếng Anh giao tiếp"
  ]);
  const [parentNotes, setParentNotes] = useState(
    "Bé hay quấy khi gần giờ ngủ trưa, nhờ cô đọc truyện tranh cho bé nghe. Thuốc hạ sốt để sẵn trên nóc tủ lạnh nếu bé ấm đầu."
  );

  // Price calculations
  const pricePerHour = 120000;
  // Calculate hours between startTime and endTime
  const [startH, startM] = startTime.split(":").map(Number);
  const [endH, endM] = endTime.split(":").map(Number);
  const totalHours = Math.max(1, endH + endM / 60 - (startH + startM / 60));
  const totalAmount = totalHours * pricePerHour;
  const depositAmount = Math.round(totalAmount * 0.3);
  const remainingAmount = totalAmount - depositAmount;

  const childrenList = [
    { id: 1, name: "Nguyễn Gia Hưng (Bé Bắp)", age: 5, allergy: "Dị ứng lạc" },
    { id: 2, name: "Nguyễn Tuệ Mẫn (Bé Nhím)", age: 2, allergy: "Không dị ứng" }
  ];

  const handleNextStep = () => {
    if (step === 1) setStep(2);
    else if (step === 2) setStep(3);
  };

  const handlePrevStep = () => {
    if (step === 3) setStep(2);
    else if (step === 2) setStep(1);
  };

  const handleConfirmBooking = () => {
    setIsSuccess(true);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-4xl">
        {/* Tiêu đề trang */}
        <div className="pb-6 border-b border-slate-200">
          <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
            <CalendarCheck className="w-3.5 h-3.5 text-teal-600" />
            Quy trình đặt lịch an tâm
          </div>
          <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
            Đặt Lịch Chăm Sóc Trẻ & Kèm Kỹ Năng
          </h1>
          <p className="mt-2 text-base text-slate-600">
            Người giữ trẻ: <strong className="text-slate-900">Cô Nguyễn Thị Thu Hà</strong> (Đã xác thực CCCD & Bằng Sư Phạm).
          </p>
        </div>

        {/* Stepper To Bản Dễ Nhìn */}
        <div className="mt-6 grid grid-cols-3 gap-2 sm:gap-4 text-center">
          <div
            className={`p-3 sm:p-4 rounded-2xl border-2 transition-all ${
              step === 1
                ? "bg-teal-50 border-teal-600 text-teal-900 font-bold"
                : step > 1
                ? "bg-white border-emerald-500 text-emerald-800 font-semibold"
                : "bg-white border-slate-200 text-slate-400"
            }`}
          >
            <span className="block text-xs uppercase tracking-wider mb-1">Bước 1</span>
            <span className="text-sm sm:text-base">Chọn bé & Giờ</span>
          </div>

          <div
            className={`p-3 sm:p-4 rounded-2xl border-2 transition-all ${
              step === 2
                ? "bg-teal-50 border-teal-600 text-teal-900 font-bold"
                : step > 2
                ? "bg-white border-emerald-500 text-emerald-800 font-semibold"
                : "bg-white border-slate-200 text-slate-400"
            }`}
          >
            <span className="block text-xs uppercase tracking-wider mb-1">Bước 2</span>
            <span className="text-sm sm:text-base">Yêu cầu & Dặn dò</span>
          </div>

          <div
            className={`p-3 sm:p-4 rounded-2xl border-2 transition-all ${
              step === 3
                ? "bg-teal-50 border-teal-600 text-teal-900 font-bold"
                : "bg-white border-slate-200 text-slate-400"
            }`}
          >
            <span className="block text-xs uppercase tracking-wider mb-1">Bước 3</span>
            <span className="text-sm sm:text-base">Chi phí & Cọc 30%</span>
          </div>
        </div>

        {/* NỘI DUNG TỪNG BƯỚC */}
        {!isSuccess ? (
          <div className="mt-8 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
            {/* BƯỚC 1: CHỌN BÉ & THỜI GIAN */}
            {step === 1 && (
              <div className="space-y-6">
                <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                  <Baby className="w-5 h-5 text-teal-600" />
                  1. Chọn bé cần chăm sóc trong gia đình
                </h2>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  {childrenList.map((ch) => (
                    <div
                      key={ch.id}
                      onClick={() => setSelectedChildId(ch.id)}
                      className={`p-5 rounded-2xl border-2 cursor-pointer transition-all flex items-center justify-between ${
                        selectedChildId === ch.id
                          ? "bg-teal-50/70 border-teal-600 shadow-xs"
                          : "bg-slate-50 border-slate-200 hover:border-slate-300"
                      }`}
                    >
                      <div>
                        <h3 className="font-bold text-slate-900 text-base">
                          {ch.name}
                        </h3>
                        <p className="text-sm text-slate-500 mt-1">
                          {ch.age} tuổi • Lưu ý: <span className="text-rose-600 font-semibold">{ch.allergy}</span>
                        </p>
                      </div>
                      <div
                        className={`w-6 h-6 rounded-full border-2 flex items-center justify-center ${
                          selectedChildId === ch.id
                            ? "border-teal-600 bg-teal-600 text-white"
                            : "border-slate-300"
                        }`}
                      >
                        {selectedChildId === ch.id && (
                          <div className="w-2.5 h-2.5 rounded-full bg-white" />
                        )}
                      </div>
                    </div>
                  ))}
                </div>

                <div className="pt-4 border-t border-slate-100">
                  <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <Clock className="w-5 h-5 text-teal-600" />
                    2. Chọn ngày & Khung giờ làm việc
                  </h2>

                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                      <label className="block text-sm font-semibold text-slate-800 mb-1">
                        Ngày làm việc
                      </label>
                      <input
                        type="date"
                        value={bookingDate}
                        onChange={(e) => setBookingDate(e.target.value)}
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-800 mb-1">
                        Giờ bắt đầu
                      </label>
                      <input
                        type="time"
                        value={startTime}
                        onChange={(e) => setStartTime(e.target.value)}
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-800 mb-1">
                        Giờ kết thúc
                      </label>
                      <input
                        type="time"
                        value={endTime}
                        onChange={(e) => setEndTime(e.target.value)}
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                      />
                    </div>
                  </div>

                  <p className="mt-3 text-sm text-teal-800 bg-teal-50 border border-teal-200 p-3 rounded-xl font-medium">
                    ⏱ Tổng thời lượng ca làm: <strong>{totalHours} giờ</strong> (Từ {startTime} đến {endTime} ngày {bookingDate}).
                  </p>
                </div>

                <div className="pt-4 border-t border-slate-100">
                  <label className="block text-sm font-semibold text-slate-800 mb-1">
                    Địa chỉ đón / chăm sóc trẻ tại nhà
                  </label>
                  <input
                    type="text"
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                  />
                </div>
              </div>
            )}

            {/* BƯỚC 2: YÊU CẦU ĐẶC BIỆT & DẶN DÒ */}
            {step === 2 && (
              <div className="space-y-6">
                <div>
                  <h2 className="text-xl font-bold text-slate-900 mb-2">
                    Các kỹ năng mong muốn bảo mẫu thực hiện trong ca làm:
                  </h2>
                  <p className="text-sm text-slate-500 mb-4">
                    Chọn các hoạt động trọng tâm mà người giữ trẻ sẽ tập trung hỗ trợ bé.
                  </p>

                  <div className="flex flex-wrap gap-2.5">
                    {[
                      "Chăm sóc ăn dặm",
                      "Tiếng Anh giao tiếp",
                      "Kèm bài tập toán",
                      "Rèn luyện tự lập",
                      "Dạy đàn Piano cơ bản",
                      "Kể chuyện & Phát triển tư duy",
                      "Tắm rửa & Vệ sinh cá nhân"
                    ].map((skill) => {
                      const isChecked = specialSkills.includes(skill);
                      return (
                        <button
                          key={skill}
                          type="button"
                          onClick={() => {
                            if (isChecked) {
                              setSpecialSkills(specialSkills.filter((s) => s !== skill));
                            } else {
                              setSpecialSkills([...specialSkills, skill]);
                            }
                          }}
                          className={`px-4 py-2.5 rounded-xl text-sm font-semibold transition ${
                            isChecked
                              ? "bg-teal-600 text-white shadow-xs"
                              : "bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200"
                          }`}
                        >
                          {isChecked ? "✓ " : "+ "}
                          {skill}
                        </button>
                      );
                    })}
                  </div>
                </div>

                <div className="pt-4 border-t border-slate-100">
                  <label className="block text-base font-bold text-slate-900 mb-2">
                    Ghi chú chi tiết cho người giữ trẻ (Thực đơn, dặn dò thuốc men, thói quen)
                  </label>
                  <textarea
                    rows={4}
                    value={parentNotes}
                    onChange={(e) => setParentNotes(e.target.value)}
                    className="w-full p-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                    placeholder="Nhập bất kỳ dặn dò quan trọng nào phụ huynh muốn bảo mẫu lưu ý..."
                  />
                  <div className="mt-2 flex items-center gap-2 text-xs text-amber-700 bg-amber-50 p-3 rounded-xl border border-amber-200 font-medium">
                    <Info className="w-4 h-4 shrink-0" />
                    <span>
                      Hồ sơ dị ứng của bé sẽ được tự động đính kèm vào phiếu đặt lịch để bảo mẫu đối chiếu.
                    </span>
                  </div>
                </div>
              </div>
            )}

            {/* BƯỚC 3: CHI PHÍ & ĐẶT CỌC 30% QUA VIETQR */}
            {step === 3 && (
              <div className="space-y-6">
                <div>
                  <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <DollarSign className="w-5 h-5 text-teal-600" />
                    Bảng kê chi phí minh bạch
                  </h2>

                  <div className="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-3">
                    <div className="flex justify-between text-base text-slate-700">
                      <span>Đơn giá giờ giữ trẻ:</span>
                      <strong className="text-slate-900">{pricePerHour.toLocaleString("vi-VN")} đ / giờ</strong>
                    </div>
                    <div className="flex justify-between text-base text-slate-700">
                      <span>Tổng thời gian ca làm:</span>
                      <strong className="text-slate-900">{totalHours} giờ</strong>
                    </div>
                    <div className="flex justify-between text-base text-slate-700">
                      <span>Bảo hiểm an toàn trẻ em & phí nền tảng:</span>
                      <span className="text-emerald-700 font-bold">Miễn phí</span>
                    </div>

                    <div className="pt-3 border-t border-slate-200 flex justify-between text-lg font-bold text-slate-900">
                      <span>Tổng chi phí ca làm:</span>
                      <span className="text-slate-900">{totalAmount.toLocaleString("vi-VN")} đ</span>
                    </div>

                    {/* Làm nổi bật số tiền cọc 30% */}
                    <div className="pt-2 border-t-2 border-dashed border-slate-300 flex justify-between items-baseline">
                      <div>
                        <span className="text-base font-extrabold text-orange-600 block">
                          Tiền đặt cọc giữ chỗ (30%):
                        </span>
                        <span className="text-xs text-slate-500">
                          (Thanh toán ngay bằng VietQR bên dưới)
                        </span>
                      </div>
                      <span className="text-2xl font-black text-orange-600">
                        {depositAmount.toLocaleString("vi-VN")} đ
                      </span>
                    </div>

                    <div className="flex justify-between text-xs text-slate-500 pt-1">
                      <span>Số tiền còn lại (70%) thanh toán sau khi kết thúc ca:</span>
                      <span className="font-semibold text-slate-700">
                        {remainingAmount.toLocaleString("vi-VN")} đ
                      </span>
                    </div>
                  </div>
                </div>

                {/* Khối VietQR trực quan */}
                <div className="rounded-3xl border-2 border-teal-600 bg-teal-50/40 p-6 sm:p-7">
                  <div className="flex flex-col sm:flex-row items-center gap-6">
                    {/* Giả lập khung QR Code */}
                    <div className="w-48 h-48 bg-white border-2 border-slate-300 rounded-2xl p-3 flex flex-col items-center justify-center shadow-sm shrink-0">
                      <QrCode className="w-32 h-32 text-slate-800" />
                      <span className="text-[11px] font-bold text-teal-800 mt-1 uppercase tracking-wider">
                        Quét mã VietQR
                      </span>
                    </div>

                    <div className="space-y-2 text-sm text-slate-700">
                      <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-100 text-teal-800 text-xs font-bold">
                        <CheckCircle2 className="w-4 h-4 text-teal-600" />
                        Tự động nhận diện thanh toán
                      </span>
                      <p className="font-bold text-slate-900 text-base">
                        Ngân hàng: MB Bank (Quân Đội)
                      </p>
                      <p>
                        Số tài khoản: <strong className="text-slate-900 font-mono text-base">09088889999</strong>
                      </p>
                      <p>
                        Tên thụ hưởng: <strong className="text-slate-900 uppercase">CTCP MAM NHO VIET NAM</strong>
                      </p>
                      <p>
                        Số tiền cần chuyển: <strong className="text-orange-600 font-extrabold text-lg">{depositAmount.toLocaleString("vi-VN")} đ</strong>
                      </p>
                      <p className="text-xs text-slate-500">
                        Nội dung chuyển khoản: <strong className="font-mono bg-white px-2 py-0.5 rounded border border-slate-300 text-slate-900">COC {bookingDate.replace(/-/g, "")} MN88</strong>
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            )}

            {/* Các nút chuyển bước chuẩn h-12 */}
            <div className="mt-8 pt-6 border-t border-slate-200 flex items-center justify-between">
              {step > 1 ? (
                <button
                  type="button"
                  onClick={handlePrevStep}
                  className="h-12 px-6 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-base transition flex items-center gap-2"
                >
                  <ChevronLeft className="w-5 h-5" />
                  Quay lại
                </button>
              ) : (
                <Link
                  href="/parent/search"
                  className="h-12 px-6 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold text-base transition flex items-center"
                >
                  Hủy bỏ
                </Link>
              )}

              {step < 3 ? (
                <button
                  type="button"
                  onClick={handleNextStep}
                  className="h-12 px-8 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm hover:shadow transition flex items-center gap-2"
                >
                  Tiếp tục
                  <ChevronRight className="w-5 h-5" />
                </button>
              ) : (
                <button
                  type="button"
                  onClick={handleConfirmBooking}
                  className="h-14 px-8 rounded-2xl bg-orange-600 hover:bg-orange-700 text-white font-extrabold text-base sm:text-lg shadow-md hover:shadow-lg transition flex items-center gap-2"
                >
                  <CheckCircle2 className="w-6 h-6" />
                  Tôi Đã Chuyển Khoản Đặt Cọc ({depositAmount.toLocaleString("vi-VN")} đ)
                </button>
              )}
            </div>
          </div>
        ) : (
          /* MÀN HÌNH THÀNH CÔNG */
          <div className="mt-8 rounded-3xl bg-white p-8 sm:p-12 border border-slate-200 text-center shadow-lg animate-in zoom-in-95 duration-300 space-y-5">
            <div className="w-20 h-20 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-4xl shadow-inner">
              ✓
            </div>
            <h2 className="text-3xl font-extrabold text-slate-900">
              Đặt Lịch Thành Công!
            </h2>
            <p className="max-w-lg mx-auto text-base text-slate-600 leading-relaxed">
              Hệ thống đã ghi nhận tiền đặt cọc và gửi thông báo xác nhận tới người giữ trẻ <strong>Cô Thu Hà</strong>. Lịch làm việc của bạn đã được khóa thành công trên hệ thống.
            </p>

            <div className="max-w-md mx-auto p-4 rounded-2xl bg-slate-50 border border-slate-200 text-sm text-left space-y-2">
              <div className="flex justify-between">
                <span className="text-slate-500">Bé chăm sóc:</span>
                <strong className="text-slate-800">Nguyễn Gia Hưng (Bé Bắp)</strong>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Thời gian ca làm:</span>
                <strong className="text-slate-800">{startTime} - {endTime} ({bookingDate})</strong>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Đã thanh toán cọc:</span>
                <strong className="text-orange-600 font-bold">{depositAmount.toLocaleString("vi-VN")} đ (30%)</strong>
              </div>
            </div>

            <div className="pt-4 flex flex-col sm:flex-row gap-3 justify-center">
              <Link
                href="/parent/daily-log"
                className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm transition flex items-center justify-center gap-2"
              >
                Xem Nhật Ký Hoạt Động Của Bé
              </Link>
              <Link
                href="/parent/chat"
                className="h-12 px-6 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border-2 border-slate-200 font-bold text-base transition flex items-center justify-center"
              >
                Nhắn Tin Với Cô Thu Hà
              </Link>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
