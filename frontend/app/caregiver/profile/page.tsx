"use client";

import { useState } from "react";

// Mock data - sẽ được thay bằng API thực
const mockProfile = {
  name: "Nguyễn Thị Thu Hà",
  avatar: null,
  age: 28,
  phone: "0912 345 678",
  address: "Quận 3, TP.HCM",
  experience: "5 năm",
  bio: "Tôi có 5 năm kinh nghiệm chăm sóc trẻ từ 6 tháng đến 10 tuổi. Tốt nghiệp Sư phạm Mầm non và có chứng chỉ sơ cấp cứu Nhi khoa. Tôi yêu trẻ, kiên nhẫn và tận tâm trong từng ca làm việc.",
  rating: 4.9,
  reviewCount: 42,
  completedJobs: 156,
  kyc_status: "verified", // 'pending' | 'verified' | 'rejected'
  skills: [
    { id: 1, name: "Chăm trẻ sơ sinh", level: "Chuyên nghiệp", category: "Chăm sóc cơ bản" },
    { id: 2, name: "Tiếng Anh giao tiếp", level: "Trung cấp", category: "Học thuật" },
    { id: 3, name: "Kèm Toán tiểu học", level: "Chuyên nghiệp", category: "Học thuật" },
    { id: 4, name: "Vẽ tranh", level: "Cơ bản", category: "Năng khiếu nghệ thuật" },
    { id: 5, name: "Yoga thiếu nhi", level: "Cơ bản", category: "Thể thao" },
  ],
  hourlyRate: 120000,
  districts: ["Quận 1", "Quận 3", "Quận Bình Thạnh"],
};

const levelColors: Record<string, string> = {
  "Chuyên nghiệp": "bg-teal-50 text-teal-700 border-teal-200",
  "Trung cấp": "bg-blue-50 text-blue-700 border-blue-200",
  "Cơ bản": "bg-slate-100 text-slate-700 border-slate-200",
};

const KYC_STATUS_MAP = {
  verified: {
    label: "Đã xác thực hồ sơ & Bằng cấp",
    color: "bg-blue-50 text-blue-700 border-blue-200",
    icon: (
      <svg className="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
      </svg>
    ),
  },
  pending: {
    label: "Hồ sơ đang chờ Admin duyệt (Dự kiến 24h)",
    color: "bg-orange-50 text-orange-700 border-orange-200",
    icon: (
      <svg className="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
    ),
  },
  rejected: {
    label: "Hồ sơ bị từ chối - Vui lòng cập nhật lại",
    color: "bg-rose-50 text-rose-700 border-rose-200",
    icon: (
      <svg className="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
      </svg>
    ),
  },
};

export default function CaregiverProfilePage() {
  const [profile] = useState(mockProfile);
  const [editMode, setEditMode] = useState(false);
  const [bio, setBio] = useState(profile.bio);
  const [hourlyRate, setHourlyRate] = useState(profile.hourlyRate);
  const [saveSuccess, setSaveSuccess] = useState(false);
  const [isLoading, setIsLoading] = useState(false);

  const kycStatus = KYC_STATUS_MAP[profile.kyc_status as keyof typeof KYC_STATUS_MAP];

  const handleSave = async () => {
    setIsLoading(true);
    // TODO: Gọi API PATCH /api/caregiver/profile
    await new Promise((r) => setTimeout(r, 1000));
    setIsLoading(false);
    setEditMode(false);
    setSaveSuccess(true);
    setTimeout(() => setSaveSuccess(false), 3000);
  };

  return (
    <div className="animate-fade-in-up">
      {/* Success Banner */}
      {saveSuccess && (
        <div className="mb-6 p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center gap-3 text-green-800 font-semibold text-base">
          <svg className="w-6 h-6 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
          </svg>
          Đã lưu thông tin thành công!
        </div>
      )}

      {/* Page Header */}
      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-3xl font-bold text-slate-900">Hồ Sơ Chuyên Môn</h1>
          <p className="text-slate-500 mt-1">Quản lý thông tin cá nhân và kỹ năng chuyên môn của bạn</p>
        </div>
        <button
          id="edit-profile-btn"
          onClick={() => setEditMode(!editMode)}
          className="h-12 px-6 rounded-xl border-2 border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-base transition-all flex items-center gap-2"
        >
          <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
          </svg>
          {editMode ? "Hủy chỉnh sửa" : "Chỉnh sửa"}
        </button>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Left column: Main info */}
        <div className="lg:col-span-2 space-y-6">
          {/* Profile Card */}
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8">
            <div className="flex flex-col sm:flex-row items-center sm:items-start gap-6">
              {/* Avatar */}
              <div className="relative flex-shrink-0">
                <div className="w-28 h-28 rounded-full bg-gradient-to-br from-teal-400 to-teal-600 flex items-center justify-center text-white font-bold text-3xl shadow-md">
                  {profile.name.charAt(0)}
                </div>
                {profile.kyc_status === "verified" && (
                  <div className="absolute -bottom-1 -right-1 w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center border-2 border-white">
                    <svg className="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                      <path fillRule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clipRule="evenodd" />
                    </svg>
                  </div>
                )}
              </div>
              <div className="flex-1 text-center sm:text-left">
                <div className="flex flex-col sm:flex-row sm:items-center gap-3 mb-2">
                  <h2 className="text-2xl font-bold text-slate-900">{profile.name}</h2>
                  <span className={`inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-semibold border ${kycStatus.color}`}>
                    {kycStatus.icon}
                    {kycStatus.label}
                  </span>
                </div>
                <p className="text-slate-500 text-base">{profile.age} tuổi • {profile.experience} kinh nghiệm • {profile.address}</p>
                {/* Stats Row */}
                <div className="flex items-center gap-6 mt-4">
                  <div className="text-center">
                    <div className="text-2xl font-bold text-teal-600">{profile.rating}★</div>
                    <div className="text-sm text-slate-500">{profile.reviewCount} đánh giá</div>
                  </div>
                  <div className="w-px h-10 bg-slate-200"></div>
                  <div className="text-center">
                    <div className="text-2xl font-bold text-slate-800">{profile.completedJobs}</div>
                    <div className="text-sm text-slate-500">Ca đã hoàn thành</div>
                  </div>
                  <div className="w-px h-10 bg-slate-200"></div>
                  <div className="text-center">
                    <div className="text-2xl font-bold text-orange-600">
                      {profile.hourlyRate.toLocaleString("vi-VN")}đ
                    </div>
                    <div className="text-sm text-slate-500">mỗi giờ</div>
                  </div>
                </div>
              </div>
            </div>

            {/* Bio */}
            <div className="mt-6 pt-6 border-t border-slate-100">
              <label className="block text-base font-semibold text-slate-800 mb-2">Giới thiệu bản thân</label>
              {editMode ? (
                <textarea
                  id="bio-input"
                  rows={4}
                  value={bio}
                  onChange={(e) => setBio(e.target.value)}
                  className="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-teal-600 focus:outline-none text-base text-slate-800 resize-none"
                />
              ) : (
                <p className="text-slate-700 text-base leading-relaxed">{bio}</p>
              )}
            </div>

            {/* Hourly rate edit */}
            {editMode && (
              <div className="mt-4">
                <label className="block text-base font-semibold text-slate-800 mb-2">
                  Giá dịch vụ (đồng/giờ)
                </label>
                <input
                  id="hourly-rate-input"
                  type="number"
                  value={hourlyRate}
                  onChange={(e) => setHourlyRate(Number(e.target.value))}
                  className="w-full h-12 px-4 rounded-xl border-2 border-slate-200 focus:border-teal-600 focus:outline-none text-base text-slate-800"
                />
              </div>
            )}
          </div>

          {/* Skills Card */}
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8">
            <div className="flex items-center justify-between mb-6">
              <h3 className="text-xl font-bold text-slate-900">Kỹ Năng Chuyên Môn</h3>
              <button
                id="add-skill-btn"
                className="h-10 px-4 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 font-semibold text-sm transition-all flex items-center gap-1.5"
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 4v16m8-8H4" />
                </svg>
                Thêm kỹ năng
              </button>
            </div>
            <div className="space-y-3">
              {profile.skills.map((skill) => (
                <div
                  key={skill.id}
                  className="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-100 hover:border-teal-200 hover:bg-teal-50 transition-all"
                >
                  <div>
                    <span className="font-semibold text-slate-800 text-base">{skill.name}</span>
                    <span className="ml-2 text-sm text-slate-400">• {skill.category}</span>
                  </div>
                  <span className={`px-3 py-1 rounded-lg text-sm font-medium border ${levelColors[skill.level] || "bg-slate-100 text-slate-700 border-slate-200"}`}>
                    {skill.level}
                  </span>
                </div>
              ))}
            </div>
          </div>

          {/* Service Areas */}
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8">
            <h3 className="text-xl font-bold text-slate-900 mb-4">Địa Bàn Hoạt Động</h3>
            <div className="flex flex-wrap gap-2">
              {profile.districts.map((d) => (
                <span
                  key={d}
                  className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-teal-50 text-teal-700 border border-teal-200 font-medium text-sm"
                >
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                  {d}
                </span>
              ))}
            </div>
          </div>
        </div>

        {/* Right column: Quick Info */}
        <div className="space-y-6">
          {/* Contact Card */}
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-6">
            <h3 className="text-lg font-bold text-slate-900 mb-4">Thông Tin Liên Hệ</h3>
            <div className="space-y-3">
              <div className="flex items-center gap-3 text-base text-slate-700">
                <svg className="w-5 h-5 text-teal-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                </svg>
                {profile.phone}
              </div>
              <div className="flex items-center gap-3 text-base text-slate-700">
                <svg className="w-5 h-5 text-teal-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                {profile.address}
              </div>
            </div>
          </div>

          {/* Quick Links */}
          <div className="bg-teal-50 rounded-3xl border border-teal-200 p-6">
            <h3 className="text-lg font-bold text-teal-800 mb-4">Truy Cập Nhanh</h3>
            <div className="space-y-2">
              {[
                { href: "/caregiver/kyc", label: "Cập nhật hồ sơ KYC" },
                { href: "/caregiver/calendar", label: "Cập nhật lịch rảnh" },
                { href: "/caregiver/bookings", label: "Xem yêu cầu mới" },
              ].map((link) => (
                <a
                  key={link.href}
                  href={link.href}
                  className="flex items-center justify-between p-3 bg-white rounded-xl border border-teal-100 hover:border-teal-300 hover:shadow-sm text-sm font-medium text-slate-700 hover:text-teal-700 transition-all"
                >
                  {link.label}
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                  </svg>
                </a>
              ))}
            </div>
          </div>
        </div>
      </div>

      {/* Fixed Save Button (when in edit mode) */}
      {editMode && (
        <div className="fixed bottom-6 right-6 z-40">
          <button
            id="save-profile-btn"
            onClick={handleSave}
            disabled={isLoading}
            className="h-14 px-8 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-lg shadow-lg hover:shadow-xl transition-all flex items-center gap-3 disabled:opacity-60"
          >
            {isLoading ? (
              <>
                <svg className="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                  <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Đang lưu...
              </>
            ) : (
              <>
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
                </svg>
                Lưu thông tin
              </>
            )}
          </button>
        </div>
      )}
    </div>
  );
}
