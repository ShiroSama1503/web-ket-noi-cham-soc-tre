import type { Metadata } from "next";
import PublicShell from "./components/PublicShell";
import AppTaskbar from "./components/AppTaskbar";
import "./globals.css";

export const metadata: Metadata = {
  title: "CareNest - Kết nối Phụ huynh & Người giữ trẻ",
  description:
    "Hệ thống web kết nối phụ huynh với người giữ trẻ, gia sư và huấn luyện viên kỹ năng chuyên nghiệp, uy tín và an toàn.",
};

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html
      lang="vi"
      data-scroll-behavior="smooth"
      className="h-full scroll-smooth antialiased"
    >
      <body className="min-h-full bg-slate-50">
        <AppTaskbar />
        <div className="min-h-screen pl-[88px]">
          <PublicShell>{children}</PublicShell>
        </div>
      </body>
    </html>
  );
}
