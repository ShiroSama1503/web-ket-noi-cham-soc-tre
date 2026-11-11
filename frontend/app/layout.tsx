import type { Metadata, Viewport } from "next";
import { Be_Vietnam_Pro } from "next/font/google";
import "./globals.css";

const font = Be_Vietnam_Pro({
  variable: "--font-be-vietnam",
  subsets: ["vietnamese", "latin"],
  weight: ["400", "500", "600", "700"],
  display: "swap",
});

export const metadata: Metadata = {
  title: { default: "CareNest - Kết nối Phụ huynh & Người giữ trẻ", template: "%s · CareNest" },
  description:
    "Hệ thống web kết nối phụ huynh với người giữ trẻ, gia sư và huấn luyện viên kỹ năng chuyên nghiệp, uy tín và an toàn.",
};

export const viewport: Viewport = { themeColor: "#0d9488" };

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="vi" className={font.variable}>
      <body className="min-h-dvh font-sans">{children}</body>
    </html>
  );
}
