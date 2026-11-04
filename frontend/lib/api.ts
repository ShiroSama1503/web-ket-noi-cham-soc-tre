// API Client for fetching Caregivers, Parents, Children, and Bookings from Laravel & Supabase Database
import { createClient } from "@/lib/supabase/client";

export const API_BASE_URL =
  process.env.NEXT_PUBLIC_LARAVEL_API_URL ||
  process.env.NEXT_PUBLIC_API_URL ||
  "http://127.0.0.1:8000";

async function apiFetch(
  input: RequestInfo | URL,
  init: RequestInit = {},
): Promise<Response> {
  const supabase = createClient();
  const {
    data: { session },
  } = await supabase.auth.getSession();
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");
  if (session?.access_token) {
    headers.set("Authorization", `Bearer ${session.access_token}`);
  }

  return fetch(input, { ...init, headers });
}

// --- Types ---

export interface Skill {
  id: number;
  ten: string;
  ma_slug?: string;
  nhom_ky_nang: string;
  mo_ta?: string;
  muc_do?: string;
  kinh_nghiem_nam?: number;
}

export interface PricingPackage {
  id: number;
  ten_goi_dich_vu: string;
  loai_dich_vu: string;
  mo_ta?: string;
  don_vi_tinh: string;
  don_gia: number;
}

export interface Caregiver {
  id: number;
  ho_ten: string;
  gioi_thieu: string;
  kinh_nghiem_nam: number;
  dia_chi_lam_viec: string;
  diem_danh_gia_tb: number;
  so_luot_danh_gia: number;
  anh_dai_dien?: string;
  trang_thai_kyc: string;
  ten_tinh_thanh?: string;
  ten_phuong_xa?: string;
  ten_phu_huynh?: string;
  hourly_rate?: number;
  skills?: Skill[];
  pricing_packages?: PricingPackage[];
}

export interface Child {
  id: number;
  phu_huynh_id: number;
  ho_ten: string;
  ngay_sinh?: string;
  gioi_tinh: "NAM" | "NU" | "KHAC" | "CHUA_RO";
  di_ung?: string;
  tinh_cach?: string;
  luu_y_dac_biet?: string;
  created_at?: string;
  updated_at?: string;
}

export interface ChildPayload {
  ho_ten: string;
  ngay_sinh?: string;
  gioi_tinh?: "NAM" | "NU" | "KHAC" | "CHUA_RO";
  di_ung?: string;
  tinh_cach?: string;
  luu_y_dac_biet?: string;
}

export interface FamilyProfileResponse {
  booking: Record<string, unknown>;
  parent: {
    name: string;
    phone: string | null;
    emergencyPhone: string | null;
    address: string | null;
    mapUrl: string | null;
    note?: string;
  };
  children: Array<{
    id: string;
    name: string;
    age: number | null;
    gender: string | null;
    bloodType: string | null;
    allergies: string[];
    medicalNotes?: string;
    personality?: string;
    learningGoals: string[];
    mealPreferences: string | null;
    avatar?: string | null;
  }>;
  shiftDate: string | null;
  shiftTime: string | null;
}

export interface DailyLogEntry {
  id: number;
  don_dat_lich_id: number;
  loai_nhat_ky: string;
  noi_dung: string;
  thoi_diem: string;
  nguoi_gui: string;
}

export interface AvailabilitySlot {
  id?: number;
  day: number;
  start: string;
  end: string;
}

export interface BookingPayment {
  amount: number;
  status: string;
  bank_name: string | null;
  account_number: string | null;
  account_name: string | null;
  transfer_content: string;
}

export interface BookingCreationResponse {
  message: string;
  booking_id: number;
  payment: BookingPayment;
}

export interface AccountProfile {
  user: {
    id: number;
    ho_ten: string;
    email: string;
    so_dien_thoai?: string | null;
    vai_tro: "PHU_HUYNH" | "NGUOI_GIU_TRE";
  };
  profile: {
    gioi_thieu?: string | null;
    kinh_nghiem_nam?: number | null;
    dia_chi_lam_viec?: string | null;
    tinh_thanh_id?: number | null;
    phuong_xa_id?: number | null;
    ten_tinh_thanh?: string | null;
    ten_phuong_xa?: string | null;
    trang_thai_kyc?: string | null;
    dia_chi_chi_tiet?: string | null;
  } | null;
  skills?: Array<{
    id: number;
    danh_muc_ky_nang_id: number;
    ten: string;
    nhom_ky_nang: string;
    muc_do?: string | null;
    kinh_nghiem_nam?: number | null;
    mo_ta_kinh_nghiem?: string | null;
  }>;
}

export interface AccountProfilePayload {
  ho_ten: string;
  so_dien_thoai?: string;
  gioi_thieu?: string;
  kinh_nghiem_nam?: number;
  dia_chi_lam_viec?: string;
  tinh_thanh_id?: number | null;
  phuong_xa_id?: number | null;
  ten_ngan_hang?: string;
  chu_tai_khoan?: string;
  so_tai_khoan?: string;
  dia_chi_chi_tiet?: string;
}

export interface LocationOption {
  id: number;
  ten: string;
}

export async function getProvinces(): Promise<LocationOption[]> {
  const res = await apiFetch(`${API_BASE_URL}/api/locations/provinces`, {
    cache: "no-store",
  });
  if (!res.ok) throw new Error("Không thể tải danh sách tỉnh/thành.");
  const result = (await res.json()) as { data?: LocationOption[] };
  return result.data ?? [];
}

export async function getWards(provinceId: number): Promise<LocationOption[]> {
  const res = await apiFetch(
    `${API_BASE_URL}/api/locations/wards?province_id=${provinceId}`,
    { cache: "no-store" },
  );
  if (!res.ok) throw new Error("Không thể tải danh sách phường/xã.");
  const result = (await res.json()) as { data?: LocationOption[] };
  return result.data ?? [];
}

export interface CaregiverSkillPayload {
  danh_muc_ky_nang_id: number;
  muc_do: "CO_BAN" | "TRUNG_CAP" | "NANG_CAO" | "CHUYEN_NGHIEP";
  kinh_nghiem_nam: number;
  mo_ta_kinh_nghiem?: string;
}

export interface CaregiverSkillResponse extends Skill {
  danh_muc_ky_nang_id: number;
  kinh_nghiem_nam: number;
  mo_ta_kinh_nghiem?: string | null;
}

export async function createCaregiverSkill(
  data: CaregiverSkillPayload,
): Promise<CaregiverSkillResponse> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/skills`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
  const result = (await res.json().catch(() => null)) as {
    message?: string;
    data?: CaregiverSkillResponse;
  } | null;
  if (!res.ok || !result?.data) {
    throw new Error(result?.message || "Không thể thêm kỹ năng.");
  }
  return result.data;
}

export async function updateCaregiverSkill(
  id: number,
  data: Omit<CaregiverSkillPayload, "danh_muc_ky_nang_id">,
): Promise<CaregiverSkillResponse> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/skills/${id}`, {
    method: "PUT",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
  const result = (await res.json().catch(() => null)) as {
    message?: string;
    data?: CaregiverSkillResponse;
  } | null;
  if (!res.ok || !result?.data) {
    throw new Error(result?.message || "Không thể cập nhật kỹ năng.");
  }
  return result.data;
}

export async function getAccountProfile(): Promise<AccountProfile> {
  const res = await apiFetch(`${API_BASE_URL}/api/auth/profile`, {
    cache: "no-store",
  });
  if (!res.ok) {
    throw new Error("Không thể tải hồ sơ tài khoản.");
  }
  return res.json();
}

export async function updateAccountProfile(
  data: AccountProfilePayload,
): Promise<{ message: string }> {
  const res = await apiFetch(`${API_BASE_URL}/api/auth/profile`, {
    method: "PATCH",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
  const result = (await res.json().catch(() => null)) as {
    message?: string;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể cập nhật hồ sơ tài khoản.");
  }
  return result as { message: string };
}

// --- API Functions ---

/**
 * Lấy danh sách kỹ năng từ Database
 */
export async function getSkillCategories(): Promise<Skill[]> {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/skills/categories`, {
      cache: "no-store",
    });
    if (!res.ok) throw new Error("Failed to fetch skills");
    const json = await res.json();
    return json.data || [];
  } catch (error) {
    console.error("getSkillCategories API unavailable:", error);
    return [];
  }
}

/**
 * Lấy danh sách người giữ trẻ từ Database (có hỗ trợ lọc theo kỹ năng & tìm kiếm)
 */
export async function getCaregivers(params?: {
  skillId?: number;
  search?: string;
}): Promise<Caregiver[]> {
  try {
    const query = new URLSearchParams();
    if (params?.skillId) query.set("skill_id", String(params.skillId));
    if (params?.search) query.set("search", params.search);

    const url = `${API_BASE_URL}/api/caregivers${query.toString() ? "?" + query.toString() : ""}`;
    const res = await apiFetch(url, { cache: "no-store" });
    if (!res.ok) throw new Error("Failed to fetch caregivers");
    const json = await res.json();
    return json.data || [];
  } catch (error) {
    console.warn("getCaregivers API offline, using fallback:", error);
    return [];
  }
}

/**
 * Lấy chi tiết người giữ trẻ theo ID từ Database
 */
export async function getCaregiverById(id: string | number) {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/caregivers/${id}`, {
      cache: "no-store",
    });
    if (!res.ok) throw new Error("Failed to fetch caregiver");
    return await res.json();
  } catch (error) {
    console.warn("getCaregiverById API offline:", error);
    return null;
  }
}

/**
 * Lấy danh sách hồ sơ trẻ nhỏ từ Database
 */
export async function getChildren(): Promise<Child[]> {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/children`, {
      cache: "no-store",
    });
    if (!res.ok) throw new Error("Failed to fetch children");
    const json = await res.json();
    return json.data || [];
  } catch (error) {
    console.warn("getChildren API offline:", error);
    return [];
  }
}

/**
 * Thêm mới hồ sơ trẻ vào Database
 */
export async function createChild(data: ChildPayload): Promise<Child | null> {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/children`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data),
    });
    if (!res.ok) throw new Error("Failed to create child");
    const json = await res.json();
    return json.data;
  } catch (error) {
    console.error("createChild error:", error);
    return null;
  }
}

/**
 * Cập nhật thông tin trẻ trong Database
 */
export async function updateChild(
  id: number,
  data: Partial<ChildPayload>
): Promise<Child | null> {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/children/${id}`, {
      method: "PUT",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data),
    });
    if (!res.ok) throw new Error("Failed to update child");
    const json = await res.json();
    return json.data;
  } catch (error) {
    console.error("updateChild error:", error);
    return null;
  }
}

/**
 * Xóa hồ sơ trẻ khỏi Database
 */
export async function deleteChild(id: number): Promise<boolean> {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/children/${id}`, {
      method: "DELETE",
    });
    return res.ok;
  } catch (error) {
    console.error("deleteChild error:", error);
    return false;
  }
}

/**
 * Lấy hồ sơ Phụ huynh & Bé của một ca làm từ Database
 */
export async function getBookingFamilyProfile(
  bookingId: string | number,
  options?: { signal?: AbortSignal },
): Promise<FamilyProfileResponse> {
  const normalizedBookingId = String(bookingId).trim();
  if (!/^\d+$/.test(normalizedBookingId) || Number(normalizedBookingId) <= 0) {
    throw new Error("Mã đặt lịch không hợp lệ.");
  }

  const res = await apiFetch(
    `${API_BASE_URL}/api/bookings/${normalizedBookingId}/family-profile`,
    { cache: "no-store", signal: options?.signal },
  );
  const result = (await res.json().catch(() => null)) as
    | (FamilyProfileResponse & { message?: string })
    | { message?: string }
    | null;

  if (!res.ok) {
    throw new Error(
      result && "message" in result && result.message
        ? result.message
        : "Không thể tải hồ sơ phụ huynh và bé.",
    );
  }

  return result as FamilyProfileResponse;
}

export async function getCaregiverAvailability(weekStart?: string): Promise<{
  slots: AvailabilitySlot[];
  booked: AvailabilitySlot[];
  hasSchedule: boolean;
}> {
  const query = weekStart ? `?week_start=${encodeURIComponent(weekStart)}` : "";
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/availability${query}`, {
    cache: "no-store",
  });
  const result = (await res.json().catch(() => null)) as {
    slots?: AvailabilitySlot[];
    booked?: AvailabilitySlot[];
    has_schedule?: boolean;
    message?: string;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể tải lịch rảnh.");
  }
  return {
    slots: result?.slots || [],
    booked: result?.booked || [],
    hasSchedule: result?.has_schedule ?? false,
  };
}

export async function updateCaregiverAvailability(
  slots: AvailabilitySlot[],
  weekStart: string,
): Promise<void> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/availability`, {
    method: "PUT",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ slots, week_start: weekStart }),
  });
  const result = (await res.json().catch(() => null)) as {
    message?: string;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể cập nhật lịch rảnh.");
  }
}

export async function submitCaregiverKyc(formData: FormData): Promise<{
  status: string;
  message: string;
}> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/kyc`, {
    method: "POST",
    body: formData,
  });
  const result = (await res.json().catch(() => null)) as {
    status?: string;
    message?: string;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể gửi hồ sơ xác thực.");
  }
  return {
    status: result?.status || "PENDING",
    message: result?.message || "Hồ sơ xác thực đã được gửi.",
  };
}

export async function getCaregiverKyc(): Promise<{
  status: string;
  documents: Array<{
    id: number;
    loai_giay_to: string;
    ten_giay_to: string;
    trang_thai_duyet: string;
    ly_do_tu_choi?: string | null;
  }>;
}> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/kyc`, {
    cache: "no-store",
  });
  const result = (await res.json().catch(() => null)) as {
    status?: string;
    documents?: Array<{
      id: number;
      loai_giay_to: string;
      ten_giay_to: string;
      trang_thai_duyet: string;
      ly_do_tu_choi?: string | null;
    }>;
    message?: string;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể tải trạng thái xác thực.");
  }
  return {
    status: result?.status || "NOT_SUBMITTED",
    documents: result?.documents || [],
  };
}

export async function updateBookingStatus(
  id: string | number,
  status: "ACCEPTED" | "REJECTED",
  reason?: string,
): Promise<Record<string, unknown>> {
  const normalizedId = String(id).replace(/^BK/i, "");
  if (!/^\d+$/.test(normalizedId)) {
    throw new Error("Mã đặt lịch không hợp lệ.");
  }

  const res = await apiFetch(`${API_BASE_URL}/api/bookings/${normalizedId}/status`, {
    method: "PATCH",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ status, reason }),
  });
  const result = (await res.json().catch(() => null)) as {
    data?: Record<string, unknown>;
    message?: string;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể cập nhật trạng thái đặt lịch.");
  }
  return result?.data || {};
}

export async function createBooking(payload: {
  nguoi_giu_tre_id: number;
  tre_nho_id: number;
  bang_gia_dich_vu_id: number;
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
  ghi_chu_yeu_cau?: string;
  dia_chi_cham_soc?: string;
}): Promise<BookingCreationResponse> {
  const res = await apiFetch(`${API_BASE_URL}/api/bookings`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload),
  });
  const result = (await res.json().catch(() => null)) as
    | BookingCreationResponse
    | { message?: string }
    | null;
  if (!res.ok) {
    throw new Error(result && "message" in result && result.message
      ? result.message
      : "Không thể tạo yêu cầu đặt lịch.");
  }
  return result as BookingCreationResponse;
}

export interface WeeklyAvailabilitySlot {
  day: number; // 1 = Thứ Hai ... 7 = Chủ Nhật
  start: string; // "HH:mm"
  end: string;
  valid_from: string | null;
  valid_to: string | null;
}

export type BookingStatusCode =
  | "PENDING"
  | "ACCEPTED"
  | "CONFIRMED"
  | "REJECTED"
  | "IN_PROGRESS"
  | "WAITING_PARENT_CONFIRMATION"
  | "COMPLETED"
  | "CANCELLED";

export interface ParentBooking {
  id: number;
  trang_thai: BookingStatusCode;
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
  ghi_chu_yeu_cau: string | null;
  ly_do_tu_choi: string | null;
  dia_chi_cham_soc: string | null;
  ten_goi_dich_vu_snapshot: string;
  don_vi_tinh_snapshot: string;
  don_gia_snapshot: number | string;
  so_luong_tinh_tien: number | string;
  tong_tien: number | string;
  tien_coc: number | string;
  han_thanh_toan_coc: string | null;
  created_at: string;
  nguoi_giu_tre_id: number;
  ten_nguoi_giu_tre: string;
  anh_nguoi_giu_tre: string | null;
  ten_tre: string;
  trang_thai_coc: string | null;
  noi_dung_chuyen_khoan: string;
}

export interface PaymentAccount {
  bank_name: string | null;
  account_number: string | null;
  account_name: string | null;
}

export interface CaregiverService {
  id: number;
  danh_muc_ky_nang_id: number | null;
  ten_goi_dich_vu: string;
  loai_dich_vu: string;
  mo_ta: string | null;
  don_vi_tinh: string;
  don_gia: number | string;
  dang_hoat_dong: boolean;
}

export interface BlockedTime {
  id: number;
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
  ly_do: string | null;
  ca_ngay: boolean;
}

export async function getCaregiverServices(): Promise<CaregiverService[]> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/services`, { cache: "no-store" });
  const result = (await res.json().catch(() => null)) as { data?: CaregiverService[]; message?: string } | null;
  if (!res.ok) throw new Error(result?.message || "Không thể tải gói dịch vụ.");
  return result?.data ?? [];
}

export async function saveCaregiverService(
  data: Omit<CaregiverService, "id" | "dang_hoat_dong"> & { dang_hoat_dong?: boolean },
  id?: number,
): Promise<CaregiverService> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/services${id ? `/${id}` : ""}`, {
    method: id ? "PUT" : "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ ...data, dang_hoat_dong: data.dang_hoat_dong ?? true }),
  });
  const result = (await res.json().catch(() => null)) as { data?: CaregiverService; message?: string } | null;
  if (!res.ok || !result?.data) throw new Error(result?.message || "Không thể lưu gói dịch vụ.");
  return result.data;
}

export async function getCaregiverIncome() {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/income`, { cache: "no-store" });
  const result = await res.json();
  if (!res.ok) throw new Error(result?.message || "Không thể tải thu nhập.");
  return result as {
    summary: { completed_jobs: number; gross_amount: number; pending_amount: number; paid_amount: number };
    transactions: Array<{ id: number; date: string; gross_amount: number | string; parent_name: string; ten_goi_dich_vu_snapshot: string }>;
    bank: { ten_ngan_hang: string | null; chu_tai_khoan: string | null; so_tai_khoan: string | null; has_account_number: boolean };
  };
}

export async function updateCaregiverBankAccount(data: {
  ten_ngan_hang: string;
  chu_tai_khoan: string;
  so_tai_khoan: string;
}): Promise<void> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/bank-account`, {
    method: "PATCH",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
  const result = (await res.json().catch(() => null)) as { message?: string } | null;
  if (!res.ok) throw new Error(result?.message || "Không thể lưu tài khoản ngân hàng.");
}

export async function getCaregiverEarnings() {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/earnings`, { cache: "no-store" });
  const result = await res.json();
  if (!res.ok) throw new Error(result?.message || "Không thể tải thu nhập.");
  return result as {
    summary: { completed_jobs: number; gross_amount: number; available_balance: number; pending_payout: number };
    bank: { ten_ngan_hang: string | null; chu_tai_khoan: string | null; has_account_number: boolean };
    transactions: Array<{ id: number; date: string; amount: number; service_name: string; reserved_amount: number }>;
  };
}

export async function withdrawCaregiverEarnings(amount: number): Promise<{ message: string }> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/earnings/withdraw`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ amount }),
  });
  const result = (await res.json().catch(() => null)) as { message?: string } | null;
  if (!res.ok) throw new Error(result?.message || "Không thể gửi yêu cầu rút tiền.");
  return { message: result?.message || "Đã tiếp nhận yêu cầu rút tiền." };
}

export async function getCaregiverBlockedTimes(): Promise<BlockedTime[]> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/blocked-times`, { cache: "no-store" });
  const result = (await res.json().catch(() => null)) as { data?: BlockedTime[]; message?: string } | null;
  if (!res.ok) throw new Error(result?.message || "Không thể tải lịch nghỉ.");
  return result?.data ?? [];
}

export async function createCaregiverBlockedTime(data: {
  thoi_gian_bat_dau: string;
  thoi_gian_ket_thuc: string;
  ly_do?: string;
  ca_ngay?: boolean;
}): Promise<BlockedTime> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/blocked-times`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(data),
  });
  const result = (await res.json().catch(() => null)) as { data?: BlockedTime; message?: string } | null;
  if (!res.ok || !result?.data) throw new Error(result?.message || "Không thể thêm lịch nghỉ.");
  return result.data;
}

export async function deleteCaregiverBlockedTime(id: number): Promise<void> {
  const res = await apiFetch(`${API_BASE_URL}/api/caregiver/blocked-times/${id}`, { method: "DELETE" });
  const result = (await res.json().catch(() => null)) as { message?: string } | null;
  if (!res.ok) throw new Error(result?.message || "Không thể xóa lịch nghỉ.");
}

/**
 * Danh sách đơn của phụ huynh (kèm trạng thái cọc và tài khoản nhận cọc).
 * Khác getBookings(): báo lỗi thật thay vì trả về danh sách rỗng.
 */
export async function getParentBookings(): Promise<{
  bookings: ParentBooking[];
  paymentAccount: PaymentAccount | null;
}> {
  const res = await apiFetch(`${API_BASE_URL}/api/bookings`, { cache: "no-store" });
  const result = (await res.json().catch(() => null)) as {
    message?: string;
    data?: ParentBooking[];
    payment_account?: PaymentAccount;
  } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể tải danh sách đơn đặt lịch.");
  }
  return {
    bookings: result?.data ?? [],
    paymentAccount: result?.payment_account ?? null,
  };
}

/**
 * Phụ huynh hủy đơn (chỉ khi đơn đang PENDING hoặc ACCEPTED).
 */
export async function cancelBooking(bookingId: number, reason?: string) {
  const res = await apiFetch(`${API_BASE_URL}/api/bookings/${bookingId}/cancel`, {
    method: "PATCH",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ reason }),
  });
  const result = (await res.json().catch(() => null)) as { message?: string } | null;
  if (!res.ok) {
    throw new Error(result?.message || "Không thể hủy đơn đặt lịch.");
  }
  return result;
}

/**
 * Lấy danh sách các đơn đặt lịch từ Database
 */
export async function getBookings() {
  try {
    const res = await apiFetch(`${API_BASE_URL}/api/bookings`, {
      cache: "no-store",
    });
    if (!res.ok) throw new Error("Failed to fetch bookings");
    const json = await res.json();
    return json.data || [];
  } catch (error) {
    console.warn("getBookings error:", error);
    return [];
  }
}

/**
 * Lấy nhật ký ca làm từ Database
 */
export async function getDailyLogs(bookingId?: number): Promise<DailyLogEntry[]> {
  try {
    const url = `${API_BASE_URL}/api/daily-logs${bookingId ? "?booking_id=" + bookingId : ""}`;
    const res = await apiFetch(url, { cache: "no-store" });
    if (!res.ok) throw new Error("Failed to fetch daily logs");
    const json = await res.json();
    return json.data || [];
  } catch (error) {
    console.warn("getDailyLogs error:", error);
    return [];
  }
}

/**
 * Gửi cập nhật nhật ký ca làm vào Database
 */
export async function createDailyLog(payload: {
  don_dat_lich_id: number;
  loai_nhat_ky: string;
  noi_dung: string;
}): Promise<DailyLogEntry> {
  const res = await apiFetch(`${API_BASE_URL}/api/daily-logs`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload),
  });
  const result = (await res.json().catch(() => null)) as
    | { message?: string; data?: DailyLogEntry }
    | null;
  if (!res.ok || !result?.data) {
    throw new Error(result?.message || "Không thể gửi nhật ký ca làm.");
  }
  return result.data;
}
