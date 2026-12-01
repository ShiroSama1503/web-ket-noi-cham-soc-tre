/**
 * IP client để Laravel giới hạn tần suất. Chỉ tin `X-Forwarded-For` khi Next đứng sau reverse proxy
 * tin cậy (nginx ghi đè / nối IP thật) và đặt TRUST_FORWARDED_FOR=1. Chạy trực tiếp (`npm start`)
 * thì header này do trình duyệt tự đặt — chuyển tiếp sẽ cho phép giả IP để lách giới hạn.
 */
export function ipChuyenTiep(headers: Headers): string | null {
  if (process.env.TRUST_FORWARDED_FOR !== "1") return null;
  return headers.get("x-forwarded-for");
}
