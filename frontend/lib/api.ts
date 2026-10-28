// lib/api.ts
// Wrapper gọi Laravel API — tự động đính kèm Supabase JWT token
import { createClient } from "@/lib/supabase/client";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string
  ) {
    super(message);
    this.name = "ApiError";
  }
}

async function getAuthHeaders(): Promise<HeadersInit> {
  const supabase = createClient();
  const {
    data: { session },
  } = await supabase.auth.getSession();

  const headers: HeadersInit = {
    "Content-Type": "application/json",
    Accept: "application/json",
  };

  if (session?.access_token) {
    headers["Authorization"] = `Bearer ${session.access_token}`;
  }

  return headers;
}

async function request<T>(
  path: string,
  options: RequestInit = {}
): Promise<T> {
  const headers = await getAuthHeaders();

  const res = await fetch(`${API_URL}/api${path}`, {
    ...options,
    headers: {
      ...headers,
      ...options.headers,
    },
  });

  if (!res.ok) {
    const body = await res.json().catch(() => ({ message: res.statusText }));
    throw new ApiError(res.status, body?.message ?? "Lỗi không xác định");
  }

  return res.json() as Promise<T>;
}

// ── Caregiver endpoints ──────────────────────────────────────────────────────

export const caregiverApi = {
  /** GET /api/caregiver/profile */
  getProfile: () => request<CaregiverProfileResponse>("/caregiver/profile"),

  /** GET /api/caregiver/kyc */
  getKyc: () => request<KycResponse>("/caregiver/kyc"),

  /** GET /api/auth/me */
  getMe: () => request<MeResponse>("/auth/me"),
};

// ── Type definitions ─────────────────────────────────────────────────────────

export interface MeResponse {
  authenticated: boolean;
  user: ApplicationUser;
}

export interface ApplicationUser {
  id: number;
  auth_id: string;
  ho_ten: string;
  email: string;
  vai_tro: "NGUOI_GIU_TRE" | "PHU_HUYNH" | "ADMIN" | "SUPER_ADMIN";
  trang_thai: "ACTIVE" | "INACTIVE" | "BANNED";
  so_dien_thoai: string | null;
  created_at: string;
}

export interface CaregiverProfile {
  id: number;
  nguoi_dung_id: number;
  gioi_thieu: string | null;
  kinh_nghiem_nam: number;
  diem_danh_gia_tb: number;
  so_luot_danh_gia: number;
  anh_dai_dien: string | null;
  trang_thai_kyc: "CHUA_NOP" | "CHO_DUYET" | "DA_DUYET" | "TU_CHOI";
  tinh_thanh_id: number | null;
  phuong_xa_id: number | null;
}

export interface CaregiverSkill {
  id: number;
  ten: string;
  nhom_ky_nang: string;
  muc_do: string | null;
  kinh_nghiem_nam: number | null;
}

export interface CaregiverProfileResponse {
  user: ApplicationUser;
  profile: CaregiverProfile;
  skills: CaregiverSkill[];
}

export interface KycDocument {
  id: number;
  loai_giay_to: string;
  ten_giay_to: string;
  trang_thai_duyet: "CHO_DUYET" | "DA_DUYET" | "TU_CHOI";
  ly_do_tu_choi: string | null;
  thoi_diem_duyet: string | null;
}

export interface KycResponse {
  status: "CHUA_NOP" | "CHO_DUYET" | "DA_DUYET" | "TU_CHOI";
  documents: KycDocument[];
}

