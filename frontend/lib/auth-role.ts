export type ApplicationRole = "PHU_HUYNH" | "NGUOI_GIU_TRE";

export class ApplicationRoleError extends Error {
  constructor(
    message: string,
    public readonly status: number,
  ) {
    super(message);
    this.name = "ApplicationRoleError";
  }
}

const API_BASE_URL = (
  process.env.NEXT_PUBLIC_LARAVEL_API_URL ||
  process.env.NEXT_PUBLIC_API_URL ||
  "http://127.0.0.1:8000"
).replace(/\/+$/, "");

export function normalizeApplicationRole(value: unknown): ApplicationRole | null {
  return value === "PHU_HUYNH" || value === "NGUOI_GIU_TRE" ? value : null;
}

export async function getApplicationRole(
  accessToken: string,
): Promise<ApplicationRole | null> {
  const response = await fetch(`${API_BASE_URL}/api/auth/me`, {
    headers: {
      Authorization: `Bearer ${accessToken}`,
      Accept: "application/json",
    },
    cache: "no-store",
  });

  if (response.ok) {
    const result = (await response.json()) as {
      user?: { vai_tro?: unknown };
    };
    return normalizeApplicationRole(result.user?.vai_tro);
  }

  const result = (await response.json().catch(() => null)) as {
    message?: string;
  } | null;
  const message =
    result?.message ||
    (response.status === 401
      ? "Phiên đăng nhập không hợp lệ hoặc đã hết hạn."
      : response.status === 403
        ? "Tài khoản chưa được phép truy cập ứng dụng."
        : response.status === 404
          ? "Tài khoản chưa được liên kết với hồ sơ ứng dụng."
          : "Không thể kết nối để xác định vai trò tài khoản.");
  throw new ApplicationRoleError(message, response.status);
}

export async function getOrCreateApplicationRole(
  accessToken: string,
  metadata: Record<string, unknown> | undefined,
  fallbackName: string,
): Promise<ApplicationRole> {
  try {
    const role = await getApplicationRole(accessToken);
    if (role) return role;
  } catch (error) {
    if (!(error instanceof ApplicationRoleError) || error.status !== 404) {
      throw error;
    }
  }

  const role = normalizeApplicationRole(metadata?.vai_tro ?? metadata?.role);
  if (!role) {
    throw new ApplicationRoleError(
      "Tài khoản chưa có vai trò ứng dụng. Vui lòng đăng ký lại để hoàn tất hồ sơ.",
      404,
    );
  }

  const nameValue = metadata?.ho_ten ?? metadata?.full_name ?? fallbackName;
  const name = typeof nameValue === "string" ? nameValue.trim() : "";
  if (!name) {
    throw new ApplicationRoleError(
      "Tài khoản chưa có tên hồ sơ. Vui lòng đăng ký lại để hoàn tất hồ sơ.",
      422,
    );
  }

  const phoneValue = metadata?.so_dien_thoai ?? metadata?.phone;
  const phone = typeof phoneValue === "string" ? phoneValue.trim() : undefined;

  await createApplicationProfile(accessToken, name, role, phone);
  const resolvedRole = await getApplicationRole(accessToken);
  if (!resolvedRole) {
    throw new ApplicationRoleError(
      "Không thể hoàn tất hồ sơ ứng dụng cho tài khoản.",
      500,
    );
  }
  return resolvedRole;
}

export function getRoleHome(role: ApplicationRole): string {
  return role === "NGUOI_GIU_TRE" ? "/caregiver/profile" : "/parent/search";
}

export async function createApplicationProfile(
  accessToken: string,
  name: string,
  role: ApplicationRole,
  phone?: string,
): Promise<void> {
  const response = await fetch(`${API_BASE_URL}/api/auth/profile`, {
    method: "POST",
    headers: {
      Authorization: `Bearer ${accessToken}`,
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    body: JSON.stringify({
      name,
      role,
      ...(phone ? { so_dien_thoai: phone } : {}),
    }),
  });

  if (!response.ok && response.status !== 409) {
    const result = (await response.json().catch(() => null)) as {
      message?: string;
    } | null;
    throw new Error(result?.message || "Không thể tạo hồ sơ ứng dụng.");
  }
}
