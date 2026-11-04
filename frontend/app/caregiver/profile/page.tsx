"use client";

import { useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { Check, LoaderCircle, LogOut, Pencil, X } from "lucide-react";
import {
  AccountProfile,
  createCaregiverSkill,
  getProvinces,
  getWards,
  getSkillCategories,
  getAccountProfile,
  updateCaregiverSkill,
  updateAccountProfile,
} from "@/lib/api";
import { createClient } from "@/lib/supabase/client";

const emptyProfile = {
  name: "",
  avatar: null,
  age: 0,
  phone: "",
  address: "",
  experience: "",
  bio: "",
  rating: 0,
  reviewCount: 0,
  completedJobs: 0,
  kyc_status: "not_submitted",
  skills: [] as Array<{
    id: number;
    categoryId: number;
    name: string;
    level: string;
    category: string;
    levelValue: (typeof skillLevels)[number]["value"];
    experienceYears: number;
    description: string;
  }>,
  hourlyRate: 0,
  districts: [] as string[],
};

const levelColors: Record<string, string> = {
  "Chuyên nghiệp": "bg-teal-50 text-teal-700 border-teal-200",
  "Trung cấp": "bg-blue-50 text-blue-700 border-blue-200",
  "Cơ bản": "bg-slate-100 text-slate-700 border-slate-200",
};

const skillLevels = [
  { value: "CO_BAN", label: "Cơ bản" },
  { value: "TRUNG_CAP", label: "Trung cấp" },
  { value: "NANG_CAO", label: "Nâng cao" },
  { value: "CHUYEN_NGHIEP", label: "Chuyên nghiệp" },
] as const;

const skillGroups: Record<string, string> = {
  CHAM_SOC: "Chăm sóc",
  HOC_VAN: "Học vấn",
  NGOAI_NGU: "Ngoại ngữ",
  THE_THAO: "Thể thao",
  NANG_KHIEU: "Năng khiếu",
  KHAC: "Khác",
};

const skillLevelLabels: Record<string, string> = Object.fromEntries(
  skillLevels.map(({ value, label }) => [value, label]),
);

const KYC_STATUS_MAP = {
  not_submitted: {
    label: "Chưa gửi hồ sơ xác thực",
    color: "bg-slate-50 text-slate-700 border-slate-200",
    icon: (
      <svg className="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
      </svg>
    ),
  },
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
  const [profile, setProfile] = useState(emptyProfile);
  const [editMode, setEditMode] = useState(false);
  const [name, setName] = useState(profile.name);
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState(profile.phone);
  const [address, setAddress] = useState(profile.address);
  const [provinceId, setProvinceId] = useState("");
  const [wardId, setWardId] = useState("");
  const [provinces, setProvinces] = useState<Array<{ id: number; ten: string }>>([]);
  const [wards, setWards] = useState<Array<{ id: number; ten: string }>>([]);
  const [experience, setExperience] = useState(profile.experience);
  const [bio, setBio] = useState(profile.bio);
  const [saveSuccess, setSaveSuccess] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [isSkillModalOpen, setIsSkillModalOpen] = useState(false);
  const [skillCategories, setSkillCategories] = useState<
    Array<{ id: number; ten: string; nhom_ky_nang: string }>
  >([]);
  const [skillCategoryId, setSkillCategoryId] = useState("");
  const [skillLevel, setSkillLevel] =
    useState<(typeof skillLevels)[number]["value"]>("CO_BAN");
  const [skillExperience, setSkillExperience] = useState("0");
  const [skillDescription, setSkillDescription] = useState("");
  const [skillError, setSkillError] = useState<string | null>(null);
  const [isAddingSkill, setIsAddingSkill] = useState(false);
  const [editingSkillId, setEditingSkillId] = useState<number | null>(null);
  const [viewingSkillId, setViewingSkillId] = useState<number | null>(null);
  const supabase = useMemo(() => createClient(), []);
  const router = useRouter();

  useEffect(() => {
    let active = true;
    getAccountProfile()
      .then((data: AccountProfile) => {
        if (!active) return;
        const caregiver = data.profile;
        const nextProfile = {
          ...emptyProfile,
          name: data.user.ho_ten,
          phone: data.user.so_dien_thoai ?? "",
          address: caregiver?.dia_chi_lam_viec ?? "",
          experience: caregiver?.kinh_nghiem_nam
            ? `${caregiver.kinh_nghiem_nam} năm`
            : "Chưa cập nhật",
          bio: caregiver?.gioi_thieu ?? "",
          kyc_status:
            caregiver?.trang_thai_kyc?.toLowerCase() ?? "not_submitted",
          skills: (data.skills ?? []).map((skill) => ({
            id: skill.id,
            categoryId: skill.danh_muc_ky_nang_id,
            name: skill.ten,
            level: skillLevelLabels[skill.muc_do ?? ""] ?? "Cơ bản",
            category: skillGroups[skill.nhom_ky_nang] ?? skill.nhom_ky_nang,
            levelValue: (skill.muc_do ?? "CO_BAN") as (typeof skillLevels)[number]["value"],
            experienceYears: skill.kinh_nghiem_nam ?? 0,
            description: skill.mo_ta_kinh_nghiem ?? "",
          })),
          districts: [
            caregiver?.dia_chi_lam_viec,
            caregiver?.ten_phuong_xa,
            caregiver?.ten_tinh_thanh,
          ].filter((value): value is string => Boolean(value)),
        };
        setProfile(nextProfile);
        setEmail(data.user.email);
        setName(nextProfile.name);
        setPhone(nextProfile.phone);
        setAddress(nextProfile.address);
        setProvinceId(caregiver?.tinh_thanh_id ? String(caregiver.tinh_thanh_id) : "");
        setWardId(caregiver?.phuong_xa_id ? String(caregiver.phuong_xa_id) : "");
        setExperience(nextProfile.experience);
        setBio(nextProfile.bio);
      })
      .catch((error: unknown) => {
        if (active) {
          setLoadError(
            error instanceof Error
              ? error.message
              : "Không thể tải hồ sơ tài khoản.",
          );
        }
      });

    return () => {
      active = false;
    };
  }, []);

  const kycStatus =
    KYC_STATUS_MAP[profile.kyc_status as keyof typeof KYC_STATUS_MAP] ??
    KYC_STATUS_MAP.not_submitted;

  const handleSave = async () => {
    setIsLoading(true);
    setLoadError(null);
    try {
      await updateAccountProfile({
        ho_ten: name.trim(),
        so_dien_thoai: phone.trim(),
        gioi_thieu: bio.trim(),
        kinh_nghiem_nam: Number.parseInt(experience, 10) || 0,
        dia_chi_lam_viec: address.trim(),
        tinh_thanh_id: provinceId ? Number(provinceId) : null,
        phuong_xa_id: wardId ? Number(wardId) : null,
      });

      const savedProfile = await getAccountProfile();
      const caregiver = savedProfile.profile;
      const savedExperience =
        caregiver?.kinh_nghiem_nam !== null &&
        caregiver?.kinh_nghiem_nam !== undefined
          ? `${caregiver.kinh_nghiem_nam} năm`
          : "Chưa cập nhật";
      const savedAddress = caregiver?.dia_chi_lam_viec ?? "";

      setProfile((current) => ({
        ...current,
        name: savedProfile.user.ho_ten,
        phone: savedProfile.user.so_dien_thoai ?? "",
        address: savedAddress,
        experience: savedExperience,
        bio: caregiver?.gioi_thieu ?? "",
        districts: [
          savedAddress,
          caregiver?.ten_phuong_xa,
          caregiver?.ten_tinh_thanh,
        ].filter((value): value is string => Boolean(value)),
      }));
      setName(savedProfile.user.ho_ten);
      setPhone(savedProfile.user.so_dien_thoai ?? "");
      setAddress(savedAddress);
      setProvinceId(caregiver?.tinh_thanh_id ? String(caregiver.tinh_thanh_id) : "");
      setWardId(caregiver?.phuong_xa_id ? String(caregiver.phuong_xa_id) : "");
      setExperience(savedExperience);
      setBio(caregiver?.gioi_thieu ?? "");
      setEditMode(false);
      setSaveSuccess(true);
      setTimeout(() => setSaveSuccess(false), 3000);
    } catch (error) {
      setLoadError(
        error instanceof Error
          ? error.message
          : "Không thể cập nhật hồ sơ tài khoản.",
      );
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    getProvinces()
      .then(setProvinces)
      .catch((error: unknown) =>
        setLoadError(error instanceof Error ? error.message : "Không thể tải tỉnh/thành."),
      );
  }, []);

  useEffect(() => {
    if (!provinceId) {
      return;
    }

    getWards(Number(provinceId))
      .then(setWards)
      .catch((error: unknown) =>
        setLoadError(error instanceof Error ? error.message : "Không thể tải phường/xã."),
      );
  }, [provinceId]);

  async function handleSignOut() {
    setLoggingOut(true);
    setLoadError(null);
    const { error: signOutError } = await supabase.auth.signOut();
    if (signOutError) {
      setLoadError("Không thể đăng xuất. Vui lòng thử lại.");
      setLoggingOut(false);
      return;
    }
    // Không gọi router.refresh() ngay sau khi chuyển trang (có thể hủy lệnh chuyển trang).
    router.replace("/");
  }

  async function openSkillModal() {
    setSkillError(null);
    setEditingSkillId(null);
    setViewingSkillId(null);
    setIsSkillModalOpen(true);
    if (skillCategories.length > 0) return;

    const categories = await getSkillCategories();
    if (categories.length === 0) {
      setSkillError("Không thể tải danh sách kỹ năng. Vui lòng thử lại.");
      return;
    }
    setSkillCategories(categories);
    setSkillCategoryId(String(categories[0].id));
  }

  function closeSkillModal() {
    if (isAddingSkill) return;
    setIsSkillModalOpen(false);
    setSkillError(null);
    setEditingSkillId(null);
    setViewingSkillId(null);
  }

  function editSkill(skill: (typeof profile.skills)[number]) {
    setEditingSkillId(skill.id);
    setViewingSkillId(null);
    setSkillCategoryId(String(skill.categoryId));
    setSkillLevel(skill.levelValue);
    setSkillExperience(String(skill.experienceYears));
    setSkillDescription(skill.description);
    setSkillError(null);
    setIsSkillModalOpen(true);
  }

  async function viewSkill(skill: (typeof profile.skills)[number]) {
    setEditingSkillId(null);
    setViewingSkillId(skill.id);
    setSkillCategoryId(String(skill.categoryId));
    setSkillLevel(skill.levelValue);
    setSkillExperience(String(skill.experienceYears));
    setSkillDescription(skill.description);
    setSkillError(null);
    setIsSkillModalOpen(true);

    if (skillCategories.length === 0) {
      const categories = await getSkillCategories();
      setSkillCategories(categories);
    }
  }

  async function handleAddSkill(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!skillCategoryId) {
      setSkillError("Vui lòng chọn một kỹ năng.");
      return;
    }

    setIsAddingSkill(true);
    setSkillError(null);
    try {
      const skill = editingSkillId
        ? await updateCaregiverSkill(editingSkillId, {
            muc_do: skillLevel,
            kinh_nghiem_nam: Number(skillExperience),
            mo_ta_kinh_nghiem: skillDescription.trim() || undefined,
          })
        : await createCaregiverSkill({
            danh_muc_ky_nang_id: Number(skillCategoryId),
            muc_do: skillLevel,
            kinh_nghiem_nam: Number(skillExperience),
            mo_ta_kinh_nghiem: skillDescription.trim() || undefined,
          });
      setProfile((current) => ({
        ...current,
        skills: editingSkillId
          ? current.skills.map((currentSkill) =>
              currentSkill.id === editingSkillId
                ? {
                    ...currentSkill,
                    level: skillLevelLabels[skill.muc_do ?? ""] ?? "Cơ bản",
                    levelValue: skillLevel,
                    experienceYears: skill.kinh_nghiem_nam,
                    description: skill.mo_ta_kinh_nghiem ?? "",
                  }
                : currentSkill,
            )
          : [
              ...current.skills,
              {
                id: skill.id,
                categoryId: skill.danh_muc_ky_nang_id,
                name: skill.ten,
                level: skillLevelLabels[skill.muc_do ?? ""] ?? "Cơ bản",
                category: skillGroups[skill.nhom_ky_nang] ?? skill.nhom_ky_nang,
                levelValue: skillLevel,
                experienceYears: skill.kinh_nghiem_nam,
                description: skill.mo_ta_kinh_nghiem ?? "",
              },
            ],
      }));
      closeSkillModal();
      setSkillCategoryId("");
      setSkillLevel("CO_BAN");
      setSkillExperience("0");
      setSkillDescription("");
    } catch (error) {
      setSkillError(
        error instanceof Error ? error.message : "Không thể thêm kỹ năng.",
      );
    } finally {
      setIsAddingSkill(false);
    }
  }

  return (
    <div className={`animate-fade-in-up ${editMode ? "pb-28" : ""}`}>
      {/* Success Banner */}
      {saveSuccess && (
        <div className="mb-6 p-4 bg-green-50 border border-green-200 rounded-2xl flex items-center gap-3 text-green-800 font-semibold text-base">
          <svg className="w-6 h-6 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" />
          </svg>
          Đã lưu thông tin thành công!
        </div>
      )}
      {loadError && (
        <div className="mb-6 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-700">
          {loadError}
        </div>
      )}

      {/* Page Header */}
      <div className="mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="text-3xl font-bold text-slate-900">Hồ sơ tài khoản</h1>
          <p className="text-slate-500 mt-1">Xem thông tin tài khoản và hồ sơ chuyên môn của bạn</p>
        </div>
        <button
          type="button"
          onClick={handleSignOut}
          disabled={loggingOut}
          aria-busy={loggingOut}
          className="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-4 text-sm font-bold text-rose-600 shadow-sm transition hover:bg-rose-50 active:scale-[.98] disabled:cursor-wait disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 sm:w-auto"
        >
          {loggingOut ? (
            <LoaderCircle className="h-4 w-4 animate-spin" aria-hidden="true" />
          ) : (
            <LogOut className="h-4 w-4" aria-hidden="true" />
          )}
          {loggingOut ? "Đang đăng xuất..." : "Đăng xuất"}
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
              {editMode && (
                <div className="mb-5 grid gap-4 sm:grid-cols-2">
                  <label className="text-sm font-semibold text-slate-700">
                    Họ và tên
                    <input
                      value={name}
                      onChange={(event) => setName(event.target.value)}
                      className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                      required
                    />
                  </label>
                  <label className="text-sm font-semibold text-slate-700">
                    Số điện thoại
                    <input
                      value={phone}
                      onChange={(event) => setPhone(event.target.value)}
                      className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                    />
                  </label>
                  <label className="text-sm font-semibold text-slate-700">
                    Kinh nghiệm (năm)
                    <input
                      type="number"
                      min="0"
                      max="80"
                      value={experience.replace(/\D/g, "")}
                      onChange={(event) => setExperience(event.target.value)}
                      className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                    />
                  </label>
                  <label className="text-sm font-semibold text-slate-700 sm:col-span-2">
                    Địa chỉ làm việc chi tiết
                    <input
                      value={address}
                      onChange={(event) => setAddress(event.target.value)}
                      placeholder="Số nhà, tên đường, khu phố..."
                      className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                    />
                  </label>
                  <label className="text-sm font-semibold text-slate-700">
                    Tỉnh/thành phố
                    <select
                      value={provinceId}
                      onChange={(event) => {
                        setProvinceId(event.target.value);
                        setWardId("");
                      }}
                      className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                    >
                      <option value="">Chọn tỉnh/thành phố</option>
                      {provinces.map((province) => (
                        <option key={province.id} value={province.id}>
                          {province.ten}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="text-sm font-semibold text-slate-700">
                    Phường/xã
                    <select
                      value={wardId}
                      onChange={(event) => setWardId(event.target.value)}
                      disabled={!provinceId}
                      className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100"
                    >
                      <option value="">
                        {provinceId ? "Chọn phường/xã" : "Chọn tỉnh/thành trước"}
                      </option>
                      {wards.map((ward) => (
                        <option key={ward.id} value={ward.id}>
                          {ward.ten}
                        </option>
                      ))}
                    </select>
                  </label>
                </div>
              )}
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

          </div>

          {!editMode && (
            <div className="rounded-3xl border border-teal-200 bg-teal-50 p-5">
              <p className="text-sm text-teal-800">
                Bạn muốn cập nhật thông tin cá nhân hoặc hồ sơ chuyên môn?
              </p>
              <button
                id="edit-profile-btn"
                type="button"
                onClick={() => {
                  setLoadError(null);
                  setEditMode(true);
                }}
                className="mt-4 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 font-bold text-white shadow-sm transition hover:bg-teal-700 active:scale-[.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2"
              >
                <Pencil className="h-4 w-4" aria-hidden="true" />
                Thay đổi thông tin tài khoản
              </button>
            </div>
          )}

          {/* Skills Card */}
          <div className="bg-white rounded-3xl border border-slate-200 shadow-sm p-8">
            <div className="flex items-center justify-between mb-6">
              <h3 className="text-xl font-bold text-slate-900">Kỹ Năng Chuyên Môn</h3>
              <button
                id="add-skill-btn"
                type="button"
                onClick={openSkillModal}
                className="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-teal-50 px-4 text-sm font-semibold text-teal-700 transition-all hover:bg-teal-100"
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 4v16m8-8H4" />
                </svg>
                Thêm kỹ năng
              </button>
            </div>
            <div className="space-y-3">
              {profile.skills.length === 0 && (
                <p className="rounded-2xl border border-dashed border-slate-200 p-5 text-center text-sm text-slate-500">
                  Chưa có kỹ năng nào. Hãy thêm kỹ năng chuyên môn của bạn.
                </p>
              )}
              {profile.skills.map((skill) => (
                <div
                  key={skill.id}
                  role="button"
                  tabIndex={0}
                  onClick={() => viewSkill(skill)}
                  onKeyDown={(event) => {
                    if (event.key === "Enter" || event.key === " ") {
                      event.preventDefault();
                      viewSkill(skill);
                    }
                  }}
                  className="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-100 hover:border-teal-200 hover:bg-teal-50 transition-all"
                >
                  <div>
                    <span className="font-semibold text-slate-800 text-base">{skill.name}</span>
                    <span className="ml-2 text-sm text-slate-400">• {skill.category}</span>
                    <p className="mt-1 text-xs text-slate-500">{skill.experienceYears} năm kinh nghiệm</p>
                  </div>
                  <div className="flex items-center gap-2">
                    <span className={`px-3 py-1 rounded-lg text-sm font-medium border ${levelColors[skill.level] || "bg-slate-100 text-slate-700 border-slate-200"}`}>
                      {skill.level}
                    </span>
                    <button
                      type="button"
                      onClick={(event) => {
                        event.stopPropagation();
                        editSkill(skill);
                      }}
                      className="rounded-lg p-2 text-slate-500 hover:bg-white hover:text-teal-700"
                      aria-label={`Sửa kỹ năng ${skill.name}`}
                    >
                      <Pencil className="h-4 w-4" />
                    </button>
                  </div>
                </div>
              ))}
            </div>
          </div>

          {isSkillModalOpen && (
            <div
              className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4"
              role="presentation"
              onMouseDown={(event) => {
                if (event.target === event.currentTarget) closeSkillModal();
              }}
            >
              <form
                onSubmit={(event) => {
                  if (viewingSkillId !== null) {
                    event.preventDefault();
                    return;
                  }
                  handleAddSkill(event);
                }}
                className="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl"
                role="dialog"
                aria-modal="true"
                aria-labelledby="add-skill-title"
              >
                <div className="mb-5 flex items-center justify-between">
                  <h4 id="add-skill-title" className="text-xl font-bold text-slate-900">
                    {viewingSkillId !== null
                      ? "Chi tiết kỹ năng"
                      : editingSkillId
                        ? "Sửa kỹ năng chuyên môn"
                        : "Thêm kỹ năng chuyên môn"}
                  </h4>
                  <button
                    type="button"
                    onClick={closeSkillModal}
                    className="rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                    aria-label="Đóng"
                  >
                    <X className="h-5 w-5" />
                  </button>
                </div>
                {skillError && (
                  <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                    {skillError}
                  </div>
                )}
                <div className="space-y-4">
                  <label className="block text-sm font-semibold text-slate-700">
                    Kỹ năng
                    <select
                      disabled={editingSkillId !== null || viewingSkillId !== null}
                      value={skillCategoryId}
                      onChange={(event) => setSkillCategoryId(event.target.value)}
                      className={`mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none ${
                        viewingSkillId !== null ? "appearance-none" : ""
                      }`}
                      required
                    >
                      {skillCategories.map((category) => (
                        <option key={category.id} value={category.id}>
                          {category.ten} ({skillGroups[category.nhom_ky_nang] ?? category.nhom_ky_nang})
                        </option>
                      ))}
                    </select>
                  </label>
                  <div className="grid gap-4 sm:grid-cols-2">
                    <label className="block text-sm font-semibold text-slate-700">
                      Mức độ
                      <select
                        disabled={viewingSkillId !== null}
                        value={skillLevel}
                        onChange={(event) =>
                          setSkillLevel(event.target.value as (typeof skillLevels)[number]["value"])
                        }
                        className={`mt-2 h-11 w-full rounded-xl border-2 border-slate-200 bg-white px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none ${
                          viewingSkillId !== null ? "appearance-none" : ""
                        }`}
                      >
                        {skillLevels.map((level) => (
                          <option key={level.value} value={level.value}>
                            {level.label}
                          </option>
                        ))}
                      </select>
                    </label>
                    <label className="block text-sm font-semibold text-slate-700">
                      Kinh nghiệm (năm)
                      <input
                        type="number"
                        readOnly={viewingSkillId !== null}
                        min="0"
                        max="80"
                        value={skillExperience}
                        onChange={(event) => setSkillExperience(event.target.value)}
                        className="mt-2 h-11 w-full rounded-xl border-2 border-slate-200 px-3 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                        required
                      />
                    </label>
                  </div>
                  <label className="block text-sm font-semibold text-slate-700">
                    Mô tả kinh nghiệm
                    <textarea
                      rows={3}
                      readOnly={viewingSkillId !== null}
                      value={skillDescription}
                      onChange={(event) => setSkillDescription(event.target.value)}
                      maxLength={2000}
                      className="mt-2 w-full resize-none rounded-xl border-2 border-slate-200 px-3 py-2 font-normal text-slate-800 focus:border-teal-600 focus:outline-none"
                    />
                  </label>
                </div>
                <div className="mt-6 flex justify-end gap-3">
                  <button
                    type="button"
                    onClick={closeSkillModal}
                    className="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100"
                  >
                    {viewingSkillId !== null ? "Đóng" : "Hủy"}
                  </button>
                  {viewingSkillId === null && (
                    <button
                      type="submit"
                      disabled={isAddingSkill || skillCategories.length === 0}
                      className="rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                      {isAddingSkill ? (editingSkillId ? "Đang sửa..." : "Đang thêm...") : editingSkillId ? "Lưu thay đổi" : "Thêm kỹ năng"}
                    </button>
                  )}
                </div>
              </form>
            </div>
          )}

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
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8m-18 9h18a2 2 0 002-2V7a2 2 0 00-2-2H3a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                {email || "Chưa cập nhật"}
              </div>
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
        <div className="fixed inset-x-4 bottom-4 z-40 flex items-center gap-3 sm:inset-x-auto sm:bottom-6 sm:right-6">
          <button
            type="button"
            onClick={() => setEditMode(false)}
            className="inline-flex h-14 flex-1 items-center justify-center gap-2 rounded-2xl border border-slate-300 bg-white px-4 font-bold text-slate-700 shadow-lg transition hover:bg-slate-50 active:scale-[.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2 sm:flex-none sm:px-6"
          >
            <X className="h-4 w-4" aria-hidden="true" />
            Hủy
          </button>
          <button
            id="save-profile-btn"
            type="button"
            onClick={handleSave}
            disabled={isLoading}
            aria-busy={isLoading}
            className="inline-flex h-14 flex-1 items-center justify-center gap-2 rounded-2xl bg-teal-600 px-4 text-base font-bold text-white shadow-lg transition-all hover:bg-teal-700 hover:shadow-xl active:scale-[.98] disabled:cursor-wait disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 sm:flex-none sm:gap-3 sm:px-8 sm:text-lg"
          >
            {isLoading ? (
              <>
                <LoaderCircle className="h-5 w-5 animate-spin" aria-hidden="true" />
                Đang sửa...
              </>
            ) : (
              <>
                <Check className="h-5 w-5" aria-hidden="true" />
                Lưu thông tin
              </>
            )}
          </button>
        </div>
      )}
    </div>
  );
}
