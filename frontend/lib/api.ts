// API Client for fetching Caregivers, Parents, Children, and Bookings from Laravel & Supabase Database

export const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL ||
  process.env.LARAVEL_API_URL ||
  "http://127.0.0.1:8000";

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
  email: string;
  so_dien_thoai?: string;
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
  phu_huynh_id?: number;
}

export interface FamilyProfileResponse {
  booking: Record<string, unknown>;
  parent: {
    name: string;
    phone: string;
    emergencyPhone: string;
    address: string;
    mapUrl: string;
    note?: string;
  };
  children: Array<{
    id: string;
    name: string;
    age: number;
    gender: string;
    bloodType: string;
    allergies: string[];
    medicalNotes?: string;
    personality?: string;
    learningGoals: string[];
    mealPreferences: string;
    avatar?: string | null;
  }>;
  shiftDate: string;
  shiftTime: string;
}

export interface DailyLogEntry {
  id: number;
  don_dat_lich_id: number;
  loai_nhat_ky: string;
  noi_dung: string;
  thoi_diem: string;
  nguoi_gui: string;
}

// --- API Functions ---

/**
 * Lấy danh sách kỹ năng từ Database
 */
export async function getSkillCategories(): Promise<Skill[]> {
  try {
    const res = await fetch(`${API_BASE_URL}/api/skills/categories`, {
      cache: "no-store",
    });
    if (!res.ok) throw new Error("Failed to fetch skills");
    const json = await res.json();
    return json.data || [];
  } catch (error) {
    console.warn("getSkillCategories API offline, using fallback:", error);
    return [
      { id: 2, ten: "Chăm sóc trẻ an toàn", nhom_ky_nang: "CHAM_SOC" },
      { id: 3, ten: "Toán tư duy cơ bản", nhom_ky_nang: "HOC_VAN" },
      { id: 4, ten: "Tiếng Anh cơ bản", nhom_ky_nang: "NGOAI_NGU" },
      { id: 5, ten: "Vận động thể chất", nhom_ky_nang: "THEO_THAO" },
    ];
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
    const res = await fetch(url, { cache: "no-store" });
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
    const res = await fetch(`${API_BASE_URL}/api/caregivers/${id}`, {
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
export async function getChildren(parentId?: number): Promise<Child[]> {
  try {
    const url = `${API_BASE_URL}/api/children${parentId ? "?parent_id=" + parentId : ""}`;
    const res = await fetch(url, { cache: "no-store" });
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
    const res = await fetch(`${API_BASE_URL}/api/children`, {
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
    const res = await fetch(`${API_BASE_URL}/api/children/${id}`, {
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
    const res = await fetch(`${API_BASE_URL}/api/children/${id}`, {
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
  bookingId: string | number
): Promise<FamilyProfileResponse | null> {
  try {
    const res = await fetch(
      `${API_BASE_URL}/api/bookings/${bookingId}/family-profile`,
      { cache: "no-store" }
    );
    if (!res.ok) throw new Error("Failed to fetch family profile");
    return await res.json();
  } catch (error) {
    console.warn("getBookingFamilyProfile error:", error);
    return null;
  }
}

/**
 * Lấy danh sách các đơn đặt lịch từ Database
 */
export async function getBookings() {
  try {
    const res = await fetch(`${API_BASE_URL}/api/bookings`, {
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
    const res = await fetch(url, { cache: "no-store" });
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
  nguoi_dung_id?: number;
}) {
  try {
    const res = await fetch(`${API_BASE_URL}/api/daily-logs`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    if (!res.ok) throw new Error("Failed to send daily log");
    return await res.json();
  } catch (error) {
    console.error("createDailyLog error:", error);
    return null;
  }
}
