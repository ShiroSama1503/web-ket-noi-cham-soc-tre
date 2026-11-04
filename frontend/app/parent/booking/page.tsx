"use client";

import { useEffect, useMemo, useState } from "react";
import Link from "next/link";
import {
  CalendarCheck,
  Baby,
  Clock,
  CheckCircle2,
  ChevronRight,
  ChevronLeft,
  Info,
  DollarSign,
  MapPin,
  Package,
  AlertTriangle,
} from "lucide-react";
import {
  Child,
  createBooking,
  getAccountProfile,
  getCaregiverById,
  getChildren,
  PricingPackage,
  BookingPayment,
  WeeklyAvailabilitySlot,
} from "@/lib/api";
import {
  DEPOSIT_RATE,
  VIETNAM_UTC_OFFSET,
  WEEKDAY_LABELS,
  calculatePrice,
  formatVnd,
  isCoveredByAvailability,
  isoWeekday,
  mergeSlots,
  nowTimeInVietnam,
  slotsForDate,
  todayInVietnam,
  unitLabel,
} from "@/lib/booking";

interface CaregiverBookingResponse {
  caregiver?: {
    id: number | string;
    ho_ten?: string;
  };
  skills?: Array<{ id: number; ten: string }>;
  pricing_packages?: PricingPackage[];
  weekly_availability?: WeeklyAvailabilitySlot[];
}

interface LoadedCaregiver {
  id: number;
  ho_ten: string;
  skills: Array<{ id: number; ten: string }>;
  pricing_packages: PricingPackage[];
  weekly_availability: WeeklyAvailabilitySlot[];
}

function childAge(birthDate: string | null | undefined) {
  if (!birthDate) return undefined;
  const birth = new Date(birthDate);
  const now = new Date();
  let age = now.getFullYear() - birth.getFullYear();
  const hadBirthday =
    now.getMonth() > birth.getMonth() ||
    (now.getMonth() === birth.getMonth() && now.getDate() >= birth.getDate());
  if (!hadBirthday) age -= 1;
  return Math.max(0, age);
}

function formatDateVi(date: string) {
  if (!date) return "";
  const [y, m, d] = date.split("-");
  return `${WEEKDAY_LABELS[isoWeekday(date)]}, ${d}/${m}/${y}`;
}

export default function BookingPage() {
  const [step, setStep] = useState<1 | 2 | 3>(1);
  const [isSuccess, setIsSuccess] = useState(false);
  const [caregiver, setCaregiver] = useState<LoadedCaregiver | null>(null);
  const [children, setChildren] = useState<Child[]>([]);
  // Địa chỉ chăm sóc của riêng ca này (lưu vào don_dat_lich.dia_chi_cham_soc).
  // Mặc định lấy từ hồ sơ; phụ huynh có thể đổi, ví dụ đặt ca ở nhà ông bà.
  const [address, setAddress] = useState("");
  const [profileAddress, setProfileAddress] = useState("");
  const [isLoadingData, setIsLoadingData] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [showStepErrors, setShowStepErrors] = useState(false);
  const [payment, setPayment] = useState<BookingPayment | null>(null);
  const [bookingId, setBookingId] = useState<number | null>(null);

  // Form states
  const [selectedChildId, setSelectedChildId] = useState<number | null>(null);
  const [selectedPricingId, setSelectedPricingId] = useState<number | null>(null);
  const [bookingDate, setBookingDate] = useState("");
  const [startTime, setStartTime] = useState("");
  const [endTime, setEndTime] = useState("");
  const [specialSkills, setSpecialSkills] = useState<string[]>([]);
  const [parentNotes, setParentNotes] = useState("");

  // Ngày/giờ hiện tại (giờ Việt Nam). Chỉ đọc trên trình duyệt sau khi mount:
  // Next.js không cho đọc `new Date()` khi prerender Client Component.
  const [clock, setClock] = useState<{ today: string; now: string } | null>(null);
  useEffect(() => {
    const tick = () => setClock({ today: todayInVietnam(), now: nowTimeInVietnam() });
    const timer = window.setTimeout(tick, 0);
    const interval = window.setInterval(tick, 60_000);
    return () => {
      window.clearTimeout(timer);
      window.clearInterval(interval);
    };
  }, []);

  useEffect(() => {
    const queryCaregiverId = new URLSearchParams(window.location.search).get("caregiverId");
    const parsedCaregiverId = queryCaregiverId ? Number(queryCaregiverId) : NaN;
    if (!Number.isInteger(parsedCaregiverId) || parsedCaregiverId <= 0) {
      const timer = window.setTimeout(() => {
        setLoadError("Vui lòng chọn người giữ trẻ trước khi đặt lịch.");
        setIsLoadingData(false);
      }, 0);
      return () => window.clearTimeout(timer);
    }

    let active = true;
    Promise.all([
      getCaregiverById(parsedCaregiverId),
      getChildren(),
      getAccountProfile(),
    ])
      .then(([caregiverResult, childrenResult, profileResult]) => {
        if (!active) return;
        const loaded = caregiverResult as CaregiverBookingResponse | null;
        if (!loaded?.caregiver?.id) {
          throw new Error("Không tìm thấy hồ sơ người giữ trẻ hoặc hồ sơ chưa được xác thực.");
        }
        const packages = loaded.pricing_packages ?? [];
        setCaregiver({
          id: Number(loaded.caregiver.id),
          ho_ten: loaded.caregiver.ho_ten || "Người giữ trẻ",
          skills: loaded.skills ?? [],
          pricing_packages: packages,
          weekly_availability: loaded.weekly_availability ?? [],
        });
        // Mặc định chọn gói theo giờ (nếu có), nếu không thì gói đầu tiên.
        const defaultPackage =
          packages.find((pkg) => pkg.don_vi_tinh === "THEO_GIO") ?? packages[0];
        setSelectedPricingId(defaultPackage?.id ?? null);
        setChildren(childrenResult);
        if (childrenResult.length === 1) setSelectedChildId(childrenResult[0].id);
        const savedAddress = profileResult.profile?.dia_chi_chi_tiet?.trim() || "";
        setProfileAddress(savedAddress);
        setAddress(savedAddress);
      })
      .catch((error: unknown) => {
        if (active) {
          setLoadError(error instanceof Error ? error.message : "Không thể tải dữ liệu đặt lịch.");
        }
      })
      .finally(() => {
        if (active) setIsLoadingData(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const packages = useMemo(() => caregiver?.pricing_packages ?? [], [caregiver]);
  const selectedPricing = packages.find((pkg) => pkg.id === selectedPricingId);
  const price = calculatePrice(selectedPricing, startTime, endTime);
  const selectedChild = children.find((child) => child.id === selectedChildId);

  const today = clock?.today ?? "";
  const daySlots = useMemo(
    () => (caregiver && bookingDate ? slotsForDate(caregiver.weekly_availability, bookingDate) : []),
    [caregiver, bookingDate],
  );
  const freeRanges = mergeSlots(daySlots);

  // Lý do chưa thể sang bước 2 (kiểm tra trước để phụ huynh không phải đợi backend báo lỗi).
  const step1Errors: string[] = [];
  if (!selectedChildId) step1Errors.push("Chọn bé cần chăm sóc.");
  if (!selectedPricing) step1Errors.push("Chọn gói dịch vụ.");
  if (!bookingDate) step1Errors.push("Chọn ngày làm việc.");
  else if (today && bookingDate < today) step1Errors.push("Không thể đặt lịch cho ngày đã qua.");
  if (!startTime || !endTime) step1Errors.push("Chọn giờ bắt đầu và giờ kết thúc.");
  else if (endTime <= startTime) step1Errors.push("Giờ kết thúc phải sau giờ bắt đầu.");
  else if (clock && bookingDate === clock.today && startTime <= clock.now) {
    step1Errors.push("Giờ bắt đầu đã qua, vui lòng chọn giờ muộn hơn.");
  } else if (
    bookingDate &&
    caregiver &&
    !isCoveredByAvailability(caregiver.weekly_availability, bookingDate, startTime, endTime)
  ) {
    step1Errors.push("Khung giờ đã chọn nằm ngoài lịch rảnh của người giữ trẻ.");
  }
  if (!address.trim()) step1Errors.push("Nhập địa chỉ chăm sóc trẻ.");

  const handleNextStep = () => {
    if (step === 1) {
      if (step1Errors.length > 0) {
        setShowStepErrors(true);
        return;
      }
      setShowStepErrors(false);
      setStep(2);
    } else if (step === 2) {
      setStep(3);
    }
  };

  const handlePrevStep = () => {
    setSubmitError(null);
    if (step === 3) setStep(2);
    else if (step === 2) setStep(1);
  };

  const handleConfirmBooking = async () => {
    if (!caregiver || !selectedChildId || !selectedPricing) return;
    setIsSubmitting(true);
    setSubmitError(null);
    try {
      const result = await createBooking({
        nguoi_giu_tre_id: caregiver.id,
        tre_nho_id: selectedChildId,
        bang_gia_dich_vu_id: selectedPricing.id,
        // Giờ nhập là giờ Việt Nam; gửi kèm offset để backend không hiểu nhầm thành UTC.
        thoi_gian_bat_dau: `${bookingDate}T${startTime}:00${VIETNAM_UTC_OFFSET}`,
        thoi_gian_ket_thuc: `${bookingDate}T${endTime}:00${VIETNAM_UTC_OFFSET}`,
        dia_chi_cham_soc: address.trim(),
        ghi_chu_yeu_cau: [
          specialSkills.length > 0 ? `Kỹ năng mong muốn: ${specialSkills.join(", ")}` : "",
          parentNotes.trim(),
        ].filter(Boolean).join("\n") || undefined,
      });
      setPayment(result.payment);
      setBookingId(result.booking_id);
      setIsSuccess(true);
    } catch (error: unknown) {
      setSubmitError(error instanceof Error ? error.message : "Không thể tạo yêu cầu đặt lịch.");
    } finally {
      setIsSubmitting(false);
    }
  };

  const stepClass = (current: number) =>
    `p-3 sm:p-4 rounded-2xl border-2 transition-all ${
      step === current
        ? "bg-teal-50 border-teal-600 text-teal-900 font-bold"
        : step > current || isSuccess
          ? "bg-white border-emerald-500 text-emerald-800 font-semibold"
          : "bg-white border-slate-200 text-slate-400"
    }`;

  if (isLoadingData) {
    return (
      <div className="min-h-screen bg-slate-50 py-16 px-4 text-center text-slate-500">
        <div className="inline-block animate-spin rounded-full h-8 w-8 border-4 border-teal-500 border-t-transparent mb-4" />
        <p>Đang tải dữ liệu đặt lịch...</p>
      </div>
    );
  }

  if (loadError || !caregiver) {
    return (
      <div className="min-h-screen bg-slate-50 py-16 px-4">
        <div className="mx-auto max-w-lg rounded-3xl border border-slate-200 bg-white p-8 text-center space-y-4">
          <AlertTriangle className="w-10 h-10 text-amber-500 mx-auto" />
          <p className="text-base font-semibold text-slate-800">
            {loadError || "Không thể tải dữ liệu đặt lịch."}
          </p>
          <div className="flex flex-col sm:flex-row gap-3 justify-center">
            <Link
              href="/parent/search"
              className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold flex items-center justify-center"
            >
              Tìm người giữ trẻ
            </Link>
            <Link
              href="/parent/bookings"
              className="h-12 px-6 rounded-xl border-2 border-slate-200 hover:bg-slate-50 text-slate-700 font-bold flex items-center justify-center"
            >
              Xem đơn của tôi
            </Link>
          </div>
        </div>
      </div>
    );
  }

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
            Đặt lịch với {caregiver.ho_ten}
          </h1>
          <p className="mt-2 text-base text-slate-600">
            Yêu cầu sẽ được gửi tới người giữ trẻ để xác nhận. Bạn theo dõi trạng thái tại{" "}
            <Link href="/parent/bookings" className="font-semibold text-teal-700 underline">
              Đơn của tôi
            </Link>
            .
          </p>
        </div>

        {/* Stepper */}
        <div className="mt-6 grid grid-cols-3 gap-2 sm:gap-4 text-center">
          <div className={stepClass(1)}>
            <span className="block text-xs uppercase tracking-wider mb-1">Bước 1</span>
            <span className="text-sm sm:text-base">Bé, gói & giờ</span>
          </div>
          <div className={stepClass(2)}>
            <span className="block text-xs uppercase tracking-wider mb-1">Bước 2</span>
            <span className="text-sm sm:text-base">Yêu cầu & dặn dò</span>
          </div>
          <div className={stepClass(3)}>
            <span className="block text-xs uppercase tracking-wider mb-1">Bước 3</span>
            <span className="text-sm sm:text-base">Chi phí & cọc {DEPOSIT_RATE}%</span>
          </div>
        </div>

        {!isSuccess ? (
          <div className="mt-8 rounded-3xl bg-white p-6 sm:p-8 border border-slate-200 shadow-xs">
            {/* BƯỚC 1 */}
            {step === 1 && (
              <div className="space-y-8">
                {/* Chọn bé */}
                <section>
                  <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <Baby className="w-5 h-5 text-teal-600" />
                    1. Chọn bé cần chăm sóc
                  </h2>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {children.length > 0 ? children.map((child) => {
                      const age = childAge(child.ngay_sinh);
                      const isSelected = selectedChildId === child.id;
                      return (
                        <button
                          type="button"
                          key={child.id}
                          onClick={() => setSelectedChildId(child.id)}
                          className={`text-left p-5 rounded-2xl border-2 transition-all flex items-center justify-between gap-3 ${
                            isSelected
                              ? "bg-teal-50/70 border-teal-600 shadow-xs"
                              : "bg-slate-50 border-slate-200 hover:border-slate-300"
                          }`}
                        >
                          <div>
                            <h3 className="font-bold text-slate-900 text-base">{child.ho_ten}</h3>
                            <p className="text-sm text-slate-500 mt-1">
                              {age !== undefined ? `${age} tuổi • ` : ""}Dị ứng:{" "}
                              <span className={child.di_ung ? "text-rose-600 font-semibold" : ""}>
                                {child.di_ung || "Không có"}
                              </span>
                            </p>
                          </div>
                          <span
                            className={`w-6 h-6 shrink-0 rounded-full border-2 flex items-center justify-center ${
                              isSelected ? "border-teal-600 bg-teal-600" : "border-slate-300"
                            }`}
                          >
                            {isSelected && <span className="w-2.5 h-2.5 rounded-full bg-white" />}
                          </span>
                        </button>
                      );
                    }) : (
                      <p className="sm:col-span-2 rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">
                        Chưa có hồ sơ trẻ.{" "}
                        <Link href="/parent/children" className="font-semibold text-teal-700 underline">
                          Thêm hồ sơ trẻ
                        </Link>{" "}
                        trước khi đặt lịch.
                      </p>
                    )}
                  </div>
                </section>

                {/* Chọn gói dịch vụ */}
                <section className="pt-6 border-t border-slate-100">
                  <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <Package className="w-5 h-5 text-teal-600" />
                    2. Chọn gói dịch vụ
                  </h2>
                  {packages.length > 0 ? (
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      {packages.map((pkg) => {
                        const isSelected = selectedPricingId === pkg.id;
                        return (
                          <button
                            type="button"
                            key={pkg.id}
                            onClick={() => setSelectedPricingId(pkg.id)}
                            className={`text-left p-5 rounded-2xl border-2 transition-all ${
                              isSelected
                                ? "bg-teal-50/70 border-teal-600 shadow-xs"
                                : "bg-slate-50 border-slate-200 hover:border-slate-300"
                            }`}
                          >
                            <h3 className="font-bold text-slate-900">{pkg.ten_goi_dich_vu}</h3>
                            <p className="mt-1 text-lg font-extrabold text-teal-700">
                              {formatVnd(pkg.don_gia)}
                              <span className="text-sm font-medium text-slate-500"> / {unitLabel(pkg.don_vi_tinh)}</span>
                            </p>
                            {pkg.mo_ta && <p className="mt-1 text-sm text-slate-500">{pkg.mo_ta}</p>}
                          </button>
                        );
                      })}
                    </div>
                  ) : (
                    <p className="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">
                      Người giữ trẻ chưa có gói dịch vụ đang hoạt động nên chưa thể đặt lịch.
                    </p>
                  )}
                </section>

                {/* Chọn ngày & giờ */}
                <section className="pt-6 border-t border-slate-100">
                  <h2 className="text-xl font-bold text-slate-900 mb-4 flex items-center gap-2">
                    <Clock className="w-5 h-5 text-teal-600" />
                    3. Chọn ngày & khung giờ
                  </h2>

                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                      <label htmlFor="booking-date" className="block text-sm font-semibold text-slate-800 mb-1">
                        Ngày làm việc
                      </label>
                      <input
                        id="booking-date"
                        type="date"
                        min={today || undefined}
                        value={bookingDate}
                        onChange={(e) => setBookingDate(e.target.value)}
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                      />
                    </div>
                    <div>
                      <label htmlFor="start-time" className="block text-sm font-semibold text-slate-800 mb-1">
                        Giờ bắt đầu
                      </label>
                      <input
                        id="start-time"
                        type="time"
                        step={1800}
                        value={startTime}
                        onChange={(e) => setStartTime(e.target.value)}
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                      />
                    </div>
                    <div>
                      <label htmlFor="end-time" className="block text-sm font-semibold text-slate-800 mb-1">
                        Giờ kết thúc
                      </label>
                      <input
                        id="end-time"
                        type="time"
                        step={1800}
                        value={endTime}
                        onChange={(e) => setEndTime(e.target.value)}
                        className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                      />
                    </div>
                  </div>

                  {/* Lịch rảnh của ngày đã chọn */}
                  {bookingDate && (
                    <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                      <p className="text-sm font-semibold text-slate-800">
                        Lịch rảnh {formatDateVi(bookingDate)}:
                      </p>
                      {freeRanges.length > 0 ? (
                        <div className="mt-2 flex flex-wrap gap-2">
                          {freeRanges.map((range) => (
                            <button
                              type="button"
                              key={`${range.start}-${range.end}`}
                              onClick={() => {
                                setStartTime(range.start);
                                setEndTime(range.end);
                              }}
                              className="px-3 py-1.5 rounded-lg bg-teal-50 border border-teal-200 text-sm font-semibold text-teal-800 hover:bg-teal-100"
                              title="Chọn toàn bộ khung giờ này"
                            >
                              {range.start} – {range.end}
                            </button>
                          ))}
                        </div>
                      ) : (
                        <p className="mt-1 text-sm text-slate-500">
                          Người giữ trẻ không có lịch rảnh vào ngày này. Hãy chọn ngày khác.
                        </p>
                      )}
                    </div>
                  )}

                  {price.quantity > 0 && selectedPricing && (
                    <p className="mt-3 text-sm text-teal-800 bg-teal-50 border border-teal-200 p-3 rounded-xl font-medium">
                      ⏱ Ca làm {startTime} – {endTime}
                      {selectedPricing.don_vi_tinh === "THEO_GIO"
                        ? ` • ${price.quantity} giờ`
                        : ` • tính 1 ${unitLabel(selectedPricing.don_vi_tinh)}`}{" "}
                      • Tạm tính <strong>{formatVnd(price.total)}</strong>
                    </p>
                  )}
                </section>

                {/* Địa chỉ của riêng ca này: được lưu theo đơn, không đổi khi sửa hồ sơ */}
                <section className="pt-6 border-t border-slate-100">
                  <h2 className="text-xl font-bold text-slate-900 mb-2 flex items-center gap-2">
                    <MapPin className="w-5 h-5 text-teal-600" />
                    4. Địa chỉ chăm sóc
                  </h2>
                  <label htmlFor="care-address" className="sr-only">
                    Địa chỉ chăm sóc
                  </label>
                  <textarea
                    id="care-address"
                    rows={2}
                    maxLength={255}
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    placeholder="Số nhà, đường, phường/xã, tỉnh/thành phố"
                    className="w-full p-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                  />
                  <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                    <span>
                      {profileAddress
                        ? "Mặc định lấy từ hồ sơ. Bạn có thể đổi địa chỉ cho riêng ca này."
                        : "Bạn chưa có địa chỉ trong hồ sơ, hãy nhập địa chỉ cho ca này."}
                    </span>
                    {profileAddress && address.trim() !== profileAddress && (
                      <button
                        type="button"
                        onClick={() => setAddress(profileAddress)}
                        className="font-semibold text-teal-700 underline"
                      >
                        Dùng địa chỉ trong hồ sơ
                      </button>
                    )}
                  </div>
                </section>

                {showStepErrors && step1Errors.length > 0 && (
                  <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p className="font-semibold mb-1">Vui lòng hoàn tất:</p>
                    <ul className="list-disc pl-5 space-y-0.5">
                      {step1Errors.map((error) => (
                        <li key={error}>{error}</li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            )}

            {/* BƯỚC 2 */}
            {step === 2 && (
              <div className="space-y-6">
                {caregiver.skills.length > 0 && (
                  <div>
                    <h2 className="text-xl font-bold text-slate-900 mb-2">
                      Hoạt động mong muốn trong ca làm
                    </h2>
                    <p className="text-sm text-slate-500 mb-4">
                      Chọn các kỹ năng của người giữ trẻ mà bạn muốn tập trung hỗ trợ bé.
                    </p>
                    <div className="flex flex-wrap gap-2.5">
                      {caregiver.skills.map(({ ten: skill }) => {
                        const isChecked = specialSkills.includes(skill);
                        return (
                          <button
                            key={skill}
                            type="button"
                            onClick={() =>
                              setSpecialSkills(
                                isChecked
                                  ? specialSkills.filter((s) => s !== skill)
                                  : [...specialSkills, skill],
                              )
                            }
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
                )}

                <div className={caregiver.skills.length > 0 ? "pt-4 border-t border-slate-100" : ""}>
                  <label htmlFor="parent-notes" className="block text-base font-bold text-slate-900 mb-2">
                    Ghi chú cho người giữ trẻ (thực đơn, thuốc men, thói quen)
                  </label>
                  <textarea
                    id="parent-notes"
                    rows={4}
                    maxLength={4000}
                    value={parentNotes}
                    onChange={(e) => setParentNotes(e.target.value)}
                    className="w-full p-4 rounded-xl border border-slate-300 focus:border-teal-600 text-base"
                    placeholder="Nhập dặn dò quan trọng bạn muốn người giữ trẻ lưu ý..."
                  />
                  <div className="mt-2 flex items-center gap-2 text-xs text-amber-700 bg-amber-50 p-3 rounded-xl border border-amber-200 font-medium">
                    <Info className="w-4 h-4 shrink-0" />
                    <span>
                      Thông tin dị ứng và lưu ý y tế trong hồ sơ của bé sẽ được hiển thị cho người giữ trẻ khi nhận ca.
                    </span>
                  </div>
                </div>
              </div>
            )}

            {/* BƯỚC 3 */}
            {step === 3 && selectedPricing && (
              <div className="space-y-6">
                <h2 className="text-xl font-bold text-slate-900 flex items-center gap-2">
                  <DollarSign className="w-5 h-5 text-teal-600" />
                  Xác nhận thông tin & chi phí
                </h2>

                <div className="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-3 text-base text-slate-700">
                  <div className="flex justify-between gap-4">
                    <span>Bé:</span>
                    <strong className="text-slate-900 text-right">{selectedChild?.ho_ten}</strong>
                  </div>
                  <div className="flex justify-between gap-4">
                    <span>Thời gian:</span>
                    <strong className="text-slate-900 text-right">
                      {startTime} – {endTime}, {formatDateVi(bookingDate)}
                    </strong>
                  </div>
                  <div className="flex justify-between gap-4">
                    <span>Địa chỉ:</span>
                    <strong className="text-slate-900 text-right">{address.trim()}</strong>
                  </div>
                  <div className="flex justify-between gap-4">
                    <span>Gói dịch vụ:</span>
                    <strong className="text-slate-900 text-right">{selectedPricing.ten_goi_dich_vu}</strong>
                  </div>
                  <div className="flex justify-between gap-4">
                    <span>Đơn giá:</span>
                    <strong className="text-slate-900">
                      {formatVnd(price.unitPrice)} / {unitLabel(selectedPricing.don_vi_tinh)}
                    </strong>
                  </div>
                  <div className="flex justify-between gap-4">
                    <span>Số lượng tính tiền:</span>
                    <strong className="text-slate-900">
                      {price.quantity} {unitLabel(selectedPricing.don_vi_tinh)}
                    </strong>
                  </div>

                  <div className="pt-3 border-t border-slate-200 flex justify-between text-lg font-bold text-slate-900">
                    <span>Tổng chi phí:</span>
                    <span>{formatVnd(price.total)}</span>
                  </div>
                  <div className="pt-2 border-t-2 border-dashed border-slate-300 flex justify-between items-baseline">
                    <span className="text-base font-extrabold text-orange-600">
                      Tiền cọc giữ chỗ ({DEPOSIT_RATE}%):
                    </span>
                    <span className="text-2xl font-black text-orange-600">{formatVnd(price.deposit)}</span>
                  </div>
                  <div className="flex justify-between text-xs text-slate-500 pt-1">
                    <span>Còn lại thanh toán sau khi kết thúc ca:</span>
                    <span className="font-semibold text-slate-700">{formatVnd(price.remaining)}</span>
                  </div>
                </div>

                <div className="flex items-start gap-2 text-sm text-slate-700 bg-teal-50 p-4 rounded-xl border border-teal-200">
                  <Info className="w-5 h-5 shrink-0 text-teal-600 mt-0.5" />
                  <span>
                    Sau khi tạo yêu cầu, hệ thống hiển thị thông tin chuyển khoản cọc. Cọc có hạn thanh toán
                    trong 24 giờ và chỉ được xác nhận sau khi hệ thống đối soát.
                  </span>
                </div>

                {submitError && (
                  <div role="alert" className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800">
                    {submitError}
                  </div>
                )}
              </div>
            )}

            {/* Nút chuyển bước */}
            <div className="mt-8 pt-6 border-t border-slate-200 flex items-center justify-between gap-3">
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
                  href={`/parent/caregiver/${caregiver.id}`}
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
                  disabled={isSubmitting || price.total <= 0}
                  className="h-14 px-8 rounded-2xl bg-orange-600 hover:bg-orange-700 text-white font-extrabold text-base sm:text-lg shadow-md hover:shadow-lg transition flex items-center gap-2 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  <CheckCircle2 className="w-6 h-6" />
                  {isSubmitting ? "Đang gửi yêu cầu..." : "Gửi yêu cầu đặt lịch"}
                </button>
              )}
            </div>
          </div>
        ) : (
          /* MÀN HÌNH THÀNH CÔNG */
          <div className="mt-8 rounded-3xl bg-white p-8 sm:p-12 border border-slate-200 text-center shadow-lg space-y-5">
            <div className="w-20 h-20 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-4xl shadow-inner">
              ✓
            </div>
            <h2 className="text-3xl font-extrabold text-slate-900">Đã gửi yêu cầu đặt lịch</h2>
            <p className="max-w-lg mx-auto text-base text-slate-600 leading-relaxed">
              Mã đơn <strong>#{bookingId}</strong>. Yêu cầu đang chờ {caregiver.ho_ten} xác nhận. Giao dịch cọc ở
              trạng thái chờ đối soát và chỉ được tính là đã thanh toán khi hệ thống xác nhận.
            </p>

            <div className="max-w-md mx-auto p-4 rounded-2xl bg-slate-50 border border-slate-200 text-sm text-left space-y-2">
              <div className="flex justify-between gap-4">
                <span className="text-slate-500">Bé:</span>
                <strong className="text-slate-800">{selectedChild?.ho_ten}</strong>
              </div>
              <div className="flex justify-between gap-4">
                <span className="text-slate-500">Thời gian:</span>
                <strong className="text-slate-800 text-right">
                  {startTime} – {endTime}, {formatDateVi(bookingDate)}
                </strong>
              </div>
              <div className="flex justify-between gap-4">
                <span className="text-slate-500">Tiền cọc cần chuyển:</span>
                <strong className="text-orange-600 font-bold">{formatVnd(payment?.amount ?? price.deposit)}</strong>
              </div>
            </div>

            {payment && (
              <div className="max-w-md mx-auto rounded-2xl border border-orange-200 bg-orange-50 p-4 text-left text-sm space-y-2">
                <p className="font-bold text-orange-800">Thông tin chuyển khoản cọc</p>
                <p>Ngân hàng: <strong>{payment.bank_name || "Chưa cấu hình"}</strong></p>
                <p>Số tài khoản: <strong className="font-mono">{payment.account_number || "Chưa cấu hình"}</strong></p>
                <p>Chủ tài khoản: <strong>{payment.account_name || "Chưa cấu hình"}</strong></p>
                <p>Số tiền: <strong className="text-orange-700">{formatVnd(payment.amount)}</strong></p>
                <p>Nội dung: <strong className="font-mono">{payment.transfer_content}</strong></p>
                <p className="pt-2 text-xs text-orange-800">
                  Bạn có thể xem lại thông tin này bất cứ lúc nào trong Đơn của tôi. Không chuyển khoản nếu
                  thông tin ngân hàng chưa được cấu hình.
                </p>
              </div>
            )}

            <div className="pt-4 flex flex-col sm:flex-row gap-3 justify-center">
              <Link
                href="/parent/bookings"
                className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm transition flex items-center justify-center gap-2"
              >
                Xem đơn của tôi
              </Link>
              <Link
                href="/parent/search"
                className="h-12 px-6 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border-2 border-slate-200 font-bold text-base transition flex items-center justify-center"
              >
                Tìm người giữ trẻ khác
              </Link>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
