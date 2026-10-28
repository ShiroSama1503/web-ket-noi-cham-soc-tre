import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "BéYêu - Kết nối Phụ huynh & Người giữ trẻ",
  description:
    "Hệ thống web kết nối phụ huynh với người giữ trẻ, gia sư và huấn luyện viên kỹ năng chuyên nghiệp, uy tín và an toàn.",
};

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html lang="vi" className="h-full antialiased">
      <body className="min-h-full flex flex-col bg-slate-50">{children}</body>
    </html>
  );
}
