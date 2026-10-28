"use client";

import { JSX, useEffect, useState } from "react";
import { getCaregiverKyc, submitCaregiverKyc } from "@/lib/api";

type KycStatus = "not_started" | "pending" | "verified" | "rejected";

interface KycState {
  status: KycStatus;
  cccdFront: File | null;
  cccdBack: File | null;
  role: string;
  certificates: File[];
  rejectionReason?: string;
}

const ROLES = [
  { id: "caregiver", label: "Chuyên giữ trẻ", icon: "👶" },
  { id: "tutor_primary", label: "Gia sư tiểu học", icon: "📚" },
  { id: "swim_coach", label: "Huấn luyện viên bơi lội/võ thuật", icon: "🏊" },
  { id: "arts_tutor", label: "Gia sư năng khiếu", icon: "🎨" },
];

const STATUS_INFO: Record<KycStatus, { label: string; desc: string; color: string; icon: JSX.Element }> = {
  not_started: {
    label: "Chưa nộp hồ sơ",
    desc: "Vui lòng hoàn thành xác thực để bắt đầu nhận ca làm.",
    color: "bg-slate-50 text-slate-700 border-slate-200",
    icon: (
      <svg className="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
      </svg>
    ),
  },
  pending: {
    label: "Hồ sơ đang chờ Admin duyệt",
    desc: "Dự kiến trong vòng 24 giờ làm việc. Chúng tôi sẽ thông báo kết quả qua email/SMS.",
    color: "bg-orange-50 text-orange-700 border-orange-200",
    icon: (
      <svg className="w-6 h-6 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
    ),
  },
  verified: {
    label: "Đã xác thực hồ sơ & Bằng cấp",
    desc: "Hồ sơ của bạn đã được xác nhận. Huy hiệu xanh đã được gắn vào trang cá nhân.",
    color: "bg-blue-50 text-blue-700 border-blue-200",
    icon: (
      <svg className="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
      </svg>
    ),
  },
  rejected: {
    label: "Hồ sơ bị từ chối",
    desc: "",
    color: "bg-rose-50 text-rose-700 border-rose-200",
    icon: (
      <svg className="w-6 h-6 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
      </svg>
    ),
  },
};

export default function CaregiverKycPage() {
  const [kyc, setKyc] = useState<KycState>({
    status: "not_started",
    cccdFront: null,
    cccdBack: null,
    role: "caregiver",
    certificates: [],
  });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitSuccess, setSubmitSuccess] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  useEffect(() => {
    let isMounted = true;
    getCaregiverKyc()
      .then((result) => {
        if (!isMounted) return;
        const status: KycStatus =
          result.status === "PENDING"
            ? "pending"
            : result.status === "VERIFIED"
              ? "verified"
              : result.status === "REJECTED"
                ? "rejected"
                : "not_started";
        const rejectionReason = result.documents.find(
          (document) => document.ly_do_tu_choi,
        )?.ly_do_tu_choi ?? undefined;
        setKyc((previous) => ({ ...previous, status, rejectionReason }));
      })
      .catch((error: unknown) => {
        if (isMounted) {
          setErrorMessage(
            error instanceof Error
              ? error.message
              : "Không thể tải trạng thái hồ sơ xác thực.",
          );
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  const statusInfo = STATUS_INFO[kyc.status];

  const handleFileChange = (
    field: "cccdFront" | "cccdBack",
    file: File | null
  ) => {
    setKyc((prev) => ({ ...prev, [field]: file }));
  };

  const handleCertUpload = (files: FileList | null) => {
    if (!files) return;
    setKyc((prev) => ({
      ...prev,
      certificates: [...prev.certificates, ...Array.from(files)],
    }));
  };

  const handleSubmit = async () => {
    if (!kyc.cccdFront || !kyc.cccdBack) return;
    setIsSubmitting(true);
    setErrorMessage(null);

    try {
      const formData = new FormData();
      formData.append("cccd_front", kyc.cccdFront);
      formData.append("cccd_back", kyc.cccdBack);
      formData.append("role", kyc.role);
      kyc.certificates.forEach((certificate) => {
        formData.append("certificates[]", certificate);
      });

      const result = await submitCaregiverKyc(formData);
      setKyc((previous) => ({ ...previous, status: "pending" }));
      setSubmitSuccess(true);
      window.setTimeout(() => setSubmitSuccess(false), 4000);
      if (result.status !== "PENDING") {
        setErrorMessage("Hồ sơ đã được tiếp nhận nhưng trạng thái cần được kiểm tra lại.");
      }
    } catch (error: unknown) {
      setErrorMessage(
        error instanceof Error ? error.message : "Không thể gửi hồ sơ xác thực.",
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  const canEdit = kyc.status === "not_started" || kyc.status === "rejected";

  return (
    <div className="animate-fade-in-up max-w-3xl mx-auto">
      {/* Success Banner */}
      {submitSuccess && (
        <div
          role="status"
          aria-live="polite"
          className="fixed left-4 right-4 top-4 z-[70] mx-auto flex max-w-xl items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-base font-semibold text-emerald-800 shadow-lg sm:left-auto sm:right-6 sm:max-w-md"
        >
          <svg className="w-6 h-6 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
          </svg>
          Hồ sơ đã được gửi thành công! Chúng tôi sẽ kiểm tra trong vòng 24 giờ.
        </div>
      )}
      {errorMessage && (
        <div
          role="alert"
          className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-semibold text-rose-800"
        >
          {errorMessage}
        </div>
      )}

      {/* Header */}
      <div className="mb-8">
        <h1 className="text-3xl font-bold text-slate-900">Xác Thực Hồ Sơ (KYC)</h1>
        <p className="text-slate-500 mt-1">Xác thực để nhận huy hiệu tin cậy và tăng cơ hội được phụ huynh chọn</p>
      </div>

      {/* Status Banner */}
      <div className={`flex items-start gap-4 p-5 rounded-2xl border-2 mb-8 ${statusInfo.color}`}>
        <div className="shrink-0 mt-0.5">{statusInfo.icon}</div>
        <div>
          <p className="font-bold text-lg">{statusInfo.label}</p>
          <p className="text-sm mt-0.5 opacity-90">
            {statusInfo.desc}
            {kyc.status === "rejected" && kyc.rejectionReason && (
              <span className="block mt-1 font-semibold">Lý do: {kyc.rejectionReason}</span>
            )}
          </p>
        </div>
      </div>

      {/* Step 1: CCCD */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 mb-6">
        <div className="flex items-center gap-3 mb-6">
          <div className="w-9 h-9 rounded-full bg-teal-600 text-white font-bold flex items-center justify-center">1</div>
          <h2 className="text-xl font-bold text-slate-900">Ảnh CCCD / CMND hai mặt</h2>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          {(["cccdFront", "cccdBack"] as const).map((field) => (
            <div key={field}>
              <label className="block text-sm font-semibold text-slate-700 mb-2">
                {field === "cccdFront" ? "Mặt trước" : "Mặt sau"}{" "}
                <span className="text-rose-500">*</span>
              </label>
              <label
                htmlFor={`upload-${field}`}
                className={`flex flex-col items-center justify-center h-36 rounded-2xl border-2 border-dashed transition-all cursor-pointer ${kyc[field]
                  ? "border-teal-400 bg-teal-50"
                  : "border-slate-300 bg-slate-50 hover:border-teal-400 hover:bg-teal-50"
                  } ${!canEdit ? "opacity-50 cursor-not-allowed" : ""}`}
              >
                <input
                  id={`upload-${field}`}
                  type="file"
                  accept="image/*"
                  className="hidden"
                  disabled={!canEdit}
                  onChange={(e) =>
                    handleFileChange(field, e.target.files?.[0] || null)
                  }
                />
                {kyc[field] ? (
                  <>
                    <svg className="w-8 h-8 text-teal-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                    </svg>
                    <span className="text-sm font-semibold text-teal-700 text-center px-2 truncate max-w-full">
                      {kyc[field]?.name}
                    </span>
                  </>
                ) : (
                  <>
                    <svg className="w-8 h-8 text-slate-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span className="text-sm font-medium text-slate-500">Nhấp để chọn ảnh</span>
                    <span className="text-xs text-slate-400 mt-1">PNG, JPG tối đa 5MB</span>
                  </>
                )}
              </label>
            </div>
          ))}
        </div>
        <p className="mt-3 text-sm text-slate-400">
          💡 Chụp CCCD trong điều kiện đủ sáng, không bị mờ, không che khuất thông tin. Ảnh sẽ được mã hóa và bảo mật.
        </p>
      </div>

      {/* Step 2: Role */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 mb-6">
        <div className="flex items-center gap-3 mb-6">
          <div className="w-9 h-9 rounded-full bg-teal-600 text-white font-bold flex items-center justify-center">2</div>
          <h2 className="text-xl font-bold text-slate-900">Vai trò chuyên môn</h2>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          {ROLES.map((role) => (
            <label
              key={role.id}
              className={`flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all ${kyc.role === role.id
                ? "border-teal-500 bg-teal-50"
                : "border-slate-200 hover:border-teal-200 hover:bg-slate-50"
                } ${!canEdit ? "opacity-50 cursor-not-allowed" : ""}`}
            >
              <input
                type="radio"
                name="role"
                value={role.id}
                checked={kyc.role === role.id}
                disabled={!canEdit}
                onChange={() =>
                  canEdit && setKyc((prev) => ({ ...prev, role: role.id }))
                }
                className="accent-teal-600"
              />
              <span className="text-2xl">{role.icon}</span>
              <span className="font-semibold text-slate-800">{role.label}</span>
            </label>
          ))}
        </div>
      </div>

      {/* Step 3: Certificates */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 mb-8">
        <div className="flex items-center gap-3 mb-6">
          <div className="w-9 h-9 rounded-full bg-teal-600 text-white font-bold flex items-center justify-center">3</div>
          <h2 className="text-xl font-bold text-slate-900">Bằng cấp & Chứng chỉ</h2>
        </div>
        <label
          htmlFor="cert-upload"
          className={`flex flex-col items-center justify-center h-24 rounded-2xl border-2 border-dashed transition-all cursor-pointer border-slate-300 bg-slate-50 hover:border-teal-400 hover:bg-teal-50 mb-4 ${!canEdit ? "opacity-50 cursor-not-allowed" : ""}`}
        >
          <input
            id="cert-upload"
            type="file"
            multiple
            accept="image/*,.pdf"
            className="hidden"
            disabled={!canEdit}
            onChange={(e) => handleCertUpload(e.target.files)}
          />
          <svg className="w-7 h-7 text-slate-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
          </svg>
          <span className="text-sm font-medium text-slate-500">Tải lên bằng cấp / chứng chỉ (PDF hoặc ảnh)</span>
        </label>
        {kyc.certificates.length > 0 && (
          <div className="space-y-2">
            {kyc.certificates.map((cert, i) => (
              <div key={i} className="flex items-center gap-3 p-3 bg-slate-50 rounded-xl border border-slate-200">
                <svg className="w-5 h-5 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span className="text-sm text-slate-700 flex-1 truncate">{cert.name}</span>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Submit Button */}
      {canEdit && (
        <button
          id="submit-kyc-btn"
          type="button"
          onClick={handleSubmit}
          disabled={isSubmitting || !kyc.cccdFront || !kyc.cccdBack}
          aria-busy={isSubmitting}
          className="flex h-14 w-full items-center justify-center gap-3 rounded-2xl bg-teal-600 text-lg font-bold text-white shadow-md transition-all hover:bg-teal-700 active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
        >
          {isSubmitting ? (
            <>
              <svg className="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
              </svg>
              Đang gửi hồ sơ...
            </>
          ) : (
            <>
              <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
              </svg>
              Gửi hồ sơ xác thực
            </>
          )}
        </button>
      )}
    </div>
  );
}
