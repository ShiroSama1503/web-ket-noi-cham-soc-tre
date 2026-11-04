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

// Backend (php artisan serve) xử lý từng request một và mỗi request đi qua Supabase,
// nên có thể chậm; nhưng không được để giao diện chờ mãi (nút "Đang đăng nhập..." xoay vô hạn).
const AUTH_REQUEST_TIMEOUT_MS = 20_000;

/** fetch tới Laravel có timeout; lỗi mạng / quá giờ được đổi thành ApplicationRoleError (status 0). */
async function backendFetch(path: string, init: RequestInit): Promise<Response> {
  try {
    return await fetch(`${API_BASE_URL}${path}`, {
      ...init,
      cache: "no-store",
      signal: AbortSignal.timeout(AUTH_REQUEST_TIMEOUT_MS),
    });
  } catch (error) {
    const timedOut = error instanceof DOMException && error.name === "TimeoutError";
    throw new ApplicationRoleError(
      timedOut
        ? "Máy chủ phản hồi quá lâu. Vui lòng kiểm tra backend rồi thử lại."
        : "Không kết nối được máy chủ. Vui lòng kiểm tra backend đang chạy rồi thử lại.",
      0,
    );
  }
}

export async function getApplicationRole(
  accessToken: string,
): Promise<ApplicationRole | null> {
  const response = await backendFetch("/api/auth/me", {
    headers: {
      Authorization: `Bearer ${accessToken}`,
      Accept: "application/json",
    },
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

// ---------------------------------------------------------------------------
// Bộ nhớ vai trò theo phiên trình duyệt.
//
// Vai trò của một tài khoản không đổi, nhưng trước đây AppTaskbar, Navbar và
// RoleGuard đều tự gọi GET /api/auth/me ở mỗi lần tải trang / đổi tab, khiến
// thanh điều hướng lúc hiện lúc mất. Kết quả được nhớ theo user id (bộ nhớ +
// sessionStorage) và các request trùng nhau được gộp làm một.
// ---------------------------------------------------------------------------

const ROLE_CACHE_KEY = "carenest.applicationRole";

type CachedRole = { userId: string; role: ApplicationRole };

let memoryRole: CachedRole | null = null;
const inflightRoles = new Map<string, Promise<ApplicationRole | null>>();

function readStoredRole(): CachedRole | null {
  if (memoryRole) return memoryRole;
  try {
    const raw = window.sessionStorage.getItem(ROLE_CACHE_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw) as Partial<CachedRole>;
    const role = normalizeApplicationRole(parsed.role);
    if (typeof parsed.userId === "string" && role) {
      memoryRole = { userId: parsed.userId, role };
      return memoryRole;
    }
  } catch {
    // sessionStorage có thể bị chặn (chế độ riêng tư...): chỉ dùng bộ nhớ.
  }
  return null;
}

function writeCachedRole(userId: string, role: ApplicationRole) {
  memoryRole = { userId, role };
  try {
    window.sessionStorage.setItem(ROLE_CACHE_KEY, JSON.stringify(memoryRole));
  } catch {
    // Bỏ qua: vẫn còn bản trong bộ nhớ.
  }
}

/** Vai trò đã biết của user này (null nếu chưa có hoặc là user khác). */
export function readCachedRole(userId: string): ApplicationRole | null {
  if (typeof window === "undefined") return null;
  const cached = readStoredRole();
  return cached?.userId === userId ? cached.role : null;
}

/** Xóa vai trò đã nhớ (gọi khi đăng xuất / phiên không còn hợp lệ). */
export function clearCachedRole() {
  memoryRole = null;
  inflightRoles.clear();
  try {
    window.sessionStorage.removeItem(ROLE_CACHE_KEY);
  } catch {
    // Bỏ qua.
  }
}

/** Lỗi cho biết phiên / tài khoản thật sự không hợp lệ (không phải lỗi mạng tạm thời). */
export function isAuthRoleError(error: unknown) {
  return (
    error instanceof ApplicationRoleError &&
    [401, 403, 404].includes(error.status)
  );
}

/**
 * Lấy vai trò của phiên hiện tại.
 * - Mặc định dùng vai trò đã nhớ nếu có; `force: true` luôn hỏi lại backend.
 * - Các lời gọi cùng lúc cho cùng user dùng chung một request.
 * - Lỗi 401/403/404: xóa vai trò đã nhớ và ném lỗi.
 * - Lỗi tạm thời (backend chưa chạy, 5xx, mất mạng): trả về vai trò đã nhớ nếu có.
 */
export async function resolveApplicationRole(
  session: { access_token: string; user: { id: string } },
  options: { force?: boolean } = {},
): Promise<ApplicationRole | null> {
  const userId = session.user.id;
  const cached = readCachedRole(userId);
  if (cached && !options.force) return cached;

  const pending = inflightRoles.get(userId);
  if (pending) return pending;

  const request = getApplicationRole(session.access_token)
    .then((role) => {
      if (role) writeCachedRole(userId, role);
      else clearCachedRole();
      return role;
    })
    .catch((error: unknown) => {
      if (isAuthRoleError(error)) {
        clearCachedRole();
        throw error;
      }
      if (cached) return cached;
      throw error;
    })
    .finally(() => {
      inflightRoles.delete(userId);
    });

  inflightRoles.set(userId, request);
  return request;
}

/**
 * Vai trò của phiên vừa đăng nhập; tạo hồ sơ ứng dụng nếu chưa có (404).
 * Dùng chung request / bộ nhớ với thanh điều hướng (resolveApplicationRole), nên sau
 * khi đăng nhập chỉ có một lượt gọi /api/auth/me thay vì nhiều lượt xếp hàng ở backend.
 */
export async function getOrCreateApplicationRole(
  session: {
    access_token: string;
    user: { id: string; email?: string | null; user_metadata?: Record<string, unknown> };
  },
  fallbackName: string,
): Promise<ApplicationRole> {
  const accessToken = session.access_token;
  const metadata = session.user.user_metadata;
  try {
    const role = await resolveApplicationRole(session);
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
  const resolvedRole = await resolveApplicationRole(session, { force: true });
  if (!resolvedRole) {
    throw new ApplicationRoleError(
      "Không thể hoàn tất hồ sơ ứng dụng cho tài khoản.",
      500,
    );
  }
  return resolvedRole;
}

export function getRoleHome(role: ApplicationRole): string {
  return role === "NGUOI_GIU_TRE" ? "/caregiver/profile" : "/";
}

// ---------------------------------------------------------------------------
// Đăng nhập / đăng ký dùng chung một bộ trang: /auth/login và /auth/register
// (/auth chỉ còn chuyển hướng sang /auth/login, xem next.config.ts).
// ---------------------------------------------------------------------------

/** Khu vực của đường dẫn: /parent/... -> PHU_HUYNH, /caregiver/... -> NGUOI_GIU_TRE. */
export function roleForPath(path: string | null | undefined): ApplicationRole | null {
  if (!path || !path.startsWith("/") || path.startsWith("//")) return null;
  if (path === "/parent" || path.startsWith("/parent/") || path.startsWith("/parent?")) return "PHU_HUYNH";
  if (path === "/caregiver" || path.startsWith("/caregiver/") || path.startsWith("/caregiver?")) {
    return "NGUOI_GIU_TRE";
  }
  return null;
}

/**
 * Trang mở sau khi đăng nhập / đăng ký: trang được yêu cầu nếu thuộc đúng khu vực
 * của vai trò (chống chuyển hướng ra ngoài hoặc sang khu vực khác), ngược lại là
 * trang mặc định của vai trò.
 */
export function postLoginPath(role: ApplicationRole, requested: string | null | undefined): string {
  return requested && roleForPath(requested) === role ? requested : getRoleHome(role);
}

/** URL trang đăng nhập / đăng ký, kèm trang cần quay lại sau đó (nếu hợp lệ). */
export function authPageUrl(page: "login" | "register", redirect?: string | null): string {
  const base = page === "login" ? "/auth/login" : "/auth/register";
  return redirect && roleForPath(redirect)
    ? `${base}?redirect=${encodeURIComponent(redirect)}`
    : base;
}

export async function createApplicationProfile(
  accessToken: string,
  name: string,
  role: ApplicationRole,
  phone?: string,
): Promise<void> {
  const response = await backendFetch("/api/auth/profile", {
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
