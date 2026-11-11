# CareNest — Frontend (Next.js 16)

Đặc tả giao diện: [docs/rebuild/05_THIET_KE_UI.md](../docs/rebuild/05_THIET_KE_UI.md). Cách chạy cả dự án: [README gốc](../README.md).

```bash
npm install
cp .env.example .env.local   # LARAVEL_API_URL trỏ tới backend
npm run dev                  # http://localhost:3000
npm run lint && npm run typecheck && npm test && npm run build
npm run test:e2e             # Playwright: smoke + nghiệp vụ (08 §4) — cần backend seed sạch và Chromium (`npx playwright install chromium`)
```

| Thư mục | Nội dung |
|---|---|
| `app/(site)` | Trang công khai (trang chủ, chính sách hủy) — có taskbar + Footer |
| `app/auth` | Đăng nhập, đăng ký 2 bước, quên / đặt lại mật khẩu |
| `app/parent`, `app/caregiver` | Phân hệ theo vai trò (caregiver không có Footer) |
| `app/api/session` | Đăng nhập / đăng xuất phía server, đặt cookie httpOnly `carenest_token` |
| `app/api/backend/[...path]` | Proxy trình duyệt → Laravel, gắn Bearer token từ cookie |
| `proxy.ts` | Bảo vệ `/parent/*`, `/caregiver/*` (Next 16 đổi tên `middleware.ts` → `proxy.ts`) |
| `components/ui` | Bộ component chuẩn 05 §3 |
| `components/layout` | AppTaskbar (sidebar 88px / tab dưới trên mobile), chuông thông báo, Footer |
| `lib/` | `api.ts` (helper duy nhất gọi API từ trình duyệt), `api-server.ts`, `labels.ts`, `format.ts`, `types.ts` |

Quy ước: gọi API **chỉ** qua `apiFetch()`; nhãn enum chỉ lấy từ `lib/labels.ts`; không dùng `window.confirm` — dùng `ConfirmDialog`.
Lưu ý Next 16 (`cacheComponents: true`): component đọc `cookies()` / `useSearchParams()` phải nằm trong `<Suspense>`. Đọc `node_modules/next/dist/docs/` trước khi dùng API mới.
