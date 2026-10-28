"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { getBookingFamilyProfile, FamilyProfileResponse } from "@/lib/api";

const formatDate = (dateStr: string | null) =>
  dateStr
    ? new Date(dateStr).toLocaleDateString("vi-VN", {
        weekday: "long",
        day: "numeric",
        month: "numeric",
        year: "numeric",
      })
    : "Chưa cập nhật";

export default function FamilyProfileClient({ id }: { id: string }) {
  const [profile, setProfile] = useState<FamilyProfileResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [retryCount, setRetryCount] = useState(0);

  useEffect(() => {
    const controller = new AbortController();

    async function loadData() {
      setLoading(true);
      setError(null);

      try {
        const data = await getBookingFamilyProfile(id, {
          signal: controller.signal,
        });
        if (!controller.signal.aborted) {
          setProfile(data);
        }
      } catch (err) {
        if (controller.signal.aborted) return;

        const message =
          err instanceof Error
            ? err.message
            : "Không thể tải hồ sơ phụ huynh và bé.";
        console.error("Error loading family profile:", err);
        setProfile(null);
        setError(message);
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    }

    loadData();
    return () => {
      controller.abort();
    };
  }, [id, retryCount]);

  if (loading) {
    return (
      <div className="max-w-3xl mx-auto py-16 text-center">
        <div className="inline-block animate-spin rounded-full h-8 w-8 border-4 border-teal-500 border-t-transparent mb-4"></div>
        <p className="text-slate-600 font-medium">Đang tải hồ sơ từ Database...</p>
      </div>
    );
  }

  if (error) {
    return (
      <div className="max-w-3xl mx-auto py-12 text-center">
        <p className="text-rose-700 mb-4">{error}</p>
        <div className="flex items-center justify-center gap-3">
          <button
            type="button"
            onClick={() => setRetryCount((count) => count + 1)}
            className="px-6 py-2.5 rounded-xl bg-teal-600 text-white font-semibold hover:bg-teal-700 transition"
          >
            Thử tải lại
          </button>
          <Link
            href="/caregiver/bookings"
            className="px-6 py-2.5 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50 transition"
          >
            Quay lại danh sách ca làm
          </Link>
        </div>
      </div>
    );
  }

  if (!profile) {
    return (
      <div className="max-w-3xl mx-auto py-12 text-center">
        <p className="text-slate-600 mb-4">Không tìm thấy hồ sơ phụ huynh & bé trong hệ thống.</p>
        <Link
          href="/caregiver/bookings"
          className="px-6 py-2.5 rounded-xl bg-teal-600 text-white font-semibold hover:bg-teal-700 transition"
        >
          Quay lại danh sách ca làm
        </Link>
      </div>
    );
  }

  return (
    <div className="animate-fade-in-up max-w-3xl mx-auto">
      {/* Back */}
      <div className="flex items-center justify-between mb-6">
        <Link
          href="/caregiver/bookings"
          className="inline-flex items-center gap-2 text-teal-600 hover:text-teal-700 font-semibold transition-colors"
        >
          <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
          </svg>
          Quay lại danh sách yêu cầu
        </Link>
      </div>

      {/* Header */}
      <div className="mb-6">
        <h1 className="text-3xl font-bold text-slate-900">Hồ Sơ Phụ Huynh & Bé</h1>
        <p className="text-slate-500 mt-1">
          Mã đặt lịch: #{id} • Ca làm: {formatDate(profile.shiftDate)} • {profile.shiftTime}
        </p>
      </div>

      {/* Parent Info */}
      <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 mb-6">
        <h2 className="text-xl font-bold text-slate-900 mb-6 flex items-center gap-2">
          <svg className="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
          Thông tin phụ huynh
        </h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div>
            <p className="text-sm font-semibold text-slate-500 mb-1">Họ tên</p>
            <p className="text-lg font-bold text-slate-800">{profile.parent.name}</p>
          </div>
          <div>
            <p className="text-sm font-semibold text-slate-500 mb-1">Số điện thoại</p>
            {profile.parent.phone ? (
              <a
                href={`tel:${profile.parent.phone.replace(/\s/g, "")}`}
                className="text-lg font-bold text-teal-600 hover:text-teal-700 transition-colors"
              >
                {profile.parent.phone}
              </a>
            ) : (
              <p className="text-slate-500">Chưa cập nhật</p>
            )}
          </div>
        </div>
        <div className="mt-4">
          <p className="text-sm font-semibold text-slate-500 mb-1">📍 Địa chỉ làm việc</p>
          <p className="text-base text-slate-800">{profile.parent.address}</p>
          {profile.parent.mapUrl && <a
            id="view-map-btn"
            href={profile.parent.mapUrl}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-1.5 mt-2 text-sm font-semibold text-teal-600 hover:text-teal-700 transition-colors"
          >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
            </svg>
            Xem chỉ dẫn đường đi trên Google Maps
          </a>}
        </div>
        {profile.parent.note && (
          <div className="mt-4 p-4 bg-teal-50 border border-teal-200 rounded-2xl">
            <p className="text-sm font-semibold text-teal-700 mb-1">📝 Ghi chú từ phụ huynh</p>
            <p className="text-base text-teal-800">{profile.parent.note}</p>
          </div>
        )}
      </div>

      {/* Children Profiles */}
      {profile.children.map((child) => (
        <div key={child.id} className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 mb-6">
          <div className="flex items-center gap-4 mb-6">
            <div className="w-16 h-16 rounded-full bg-gradient-to-br from-orange-300 to-orange-500 flex items-center justify-center text-white font-bold text-2xl flex-shrink-0">
              {child.name.slice(0, 2)}
            </div>
            <div>
              <h2 className="text-2xl font-bold text-slate-900">{child.name}</h2>
              <p className="text-slate-500">{child.gender} • {child.age} tuổi • Nhóm máu: <span className="font-bold text-slate-700">{child.bloodType}</span></p>
            </div>
          </div>

          {/* Allergies - Critical Warning */}
          {child.allergies.length > 0 && (
            <div className="mb-5 p-5 bg-rose-50 border-2 border-rose-300 rounded-2xl">
              <div className="flex items-center gap-2 mb-3">
                <svg className="w-6 h-6 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span className="text-rose-700 font-bold text-lg">⚠️ DỊ ỨNG — CHÚ Ý QUAN TRỌNG</span>
              </div>
              <div className="flex flex-wrap gap-2 mb-3">
                {child.allergies.map((a) => (
                  <span key={a} className="px-4 py-1.5 rounded-full bg-rose-100 text-rose-800 font-bold text-base border border-rose-300">
                    {a}
                  </span>
                ))}
              </div>
              {child.medicalNotes && (
                <p className="text-rose-700 text-base">{child.medicalNotes}</p>
              )}
            </div>
          )}

          {/* Learning Goals */}
          <div className="mb-5">
            <p className="text-base font-bold text-slate-800 mb-3">🎯 Mục tiêu học tập & sinh hoạt</p>
            <ul className="space-y-2">
              {child.learningGoals.map((goal, i) => (
                <li key={i} className="flex items-start gap-2 text-base text-slate-700">
                  <svg className="w-5 h-5 text-teal-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                  </svg>
                  {goal}
                </li>
              ))}
            </ul>
          </div>

          {/* Meal preferences */}
          <div className="p-4 bg-orange-50 border border-orange-200 rounded-2xl">
            <p className="text-sm font-bold text-orange-800 mb-1">🍱 Sở thích ăn uống</p>
            <p className="text-base text-orange-700">{child.mealPreferences}</p>
          </div>

          {/* Personality */}
          <div className="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-2xl">
            <p className="text-sm font-bold text-blue-800 mb-1">👶 Tính cách & Sở thích</p>
            <p className="text-base text-blue-700">{child.personality}</p>
          </div>
        </div>
      ))}

      {/* Emergency Call Button */}
      <div className="fixed bottom-6 right-6 z-40">
        {profile.parent.emergencyPhone && <a
          id="emergency-call-btn"
          href={`tel:${profile.parent.emergencyPhone.replace(/\s/g, "")}`}
          className="flex items-center gap-3 px-6 h-14 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-base shadow-lg hover:shadow-xl transition-all"
        >
          <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
          </svg>
          Gọi phụ huynh khẩn cấp
        </a>}
      </div>
    </div>
  );
}
