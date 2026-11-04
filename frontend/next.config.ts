import type { NextConfig } from "next";
import path from "path";

const nextConfig: NextConfig = {
  cacheComponents: true,
  partialPrefetching: true,
  async redirects() {
    return [
      // Trước đây /auth là một form đăng nhập/đăng ký gộp, khác với /auth/login và
      // /auth/register. Nay chỉ dùng một bộ form; query (?redirect=...) được giữ nguyên.
      { source: "/auth", destination: "/auth/login", permanent: false },
    ];
  },
  turbopack: {
    root: path.resolve(__dirname),
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
