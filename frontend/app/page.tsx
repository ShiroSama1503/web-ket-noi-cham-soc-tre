import Link from "next/link";

export const instant = false;
type SkillCategory = {
  id: number;
  ten: string;
  ma_slug: string | null;
  nhom_ky_nang: string;
  mo_ta: string | null;
};

type CategoriesResult = {
  count: number;
  data: SkillCategory[];
  error: boolean;
};

const groupLabels: Record<string, string> = {
  CHAM_SOC: "Chăm sóc",
  HOC_VAN: "Học vấn",
  NGOAI_NGU: "Ngoại ngữ",
  THE_THAO: "Thể thao",
  NANG_KHIEU: "Năng khiếu",
  KHAC: "Khác",
};

async function getCategories(): Promise<CategoriesResult> {
  const apiBase = (
    process.env.LARAVEL_API_URL || "http://127.0.0.1:8000"
  ).replace(/\/+$/, "");

  try {
    const response = await fetch(
      `${apiBase}/api/skills/categories`,
      { cache: "no-store" }
    );

    if (!response.ok) {
      return { count: 0, data: [], error: true };
    }

    const result = (await response.json()) as {
      count?: number;
      data?: SkillCategory[];
    };

    const data = Array.isArray(result.data) ? result.data : [];

    return {
      count: typeof result.count === "number" ? result.count : data.length,
      data,
      error: false,
    };
  } catch {
    return { count: 0, data: [], error: true };
  }
}

export default async function Home() {
  const result = await getCategories();

  return (
    <main className="min-h-screen bg-[#faf9f6] text-slate-800">
      <header className="border-b border-[#e9e6df] bg-white">
        <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">
          <Link href="/" className="flex items-center gap-3">
            <span className="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#dcebe1] text-xl">
              ♡
            </span>
            <span>
              <span className="block text-lg font-bold tracking-tight">
                Mầm Nhỏ
              </span>
              <span className="text-xs text-slate-500">
                Đồng hành cùng gia đình
              </span>
            </span>
          </Link>

          <nav className="hidden items-center gap-8 text-sm font-medium md:flex">
            <a href="#gioi-thieu" className="transition hover:text-emerald-700">
              Giới thiệu
            </a>
            <a href="#ky-nang" className="transition hover:text-emerald-700">
              Danh mục kỹ năng
            </a>
          </nav>

          <a
            href="#ky-nang"
            className="rounded-full bg-[#244c3b] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#193b2c]"
          >
            Khám phá dịch vụ
          </a>
        </div>
      </header>

      <section id="gioi-thieu" className="mx-auto max-w-7xl px-6 py-16 md:py-24">
        <div className="grid items-center gap-12 md:grid-cols-[1.15fr_0.85fr]">
          <div>
            <span className="inline-flex rounded-full bg-[#e6efe8] px-4 py-2 text-sm font-medium text-[#315c44]">
              Chăm sóc · Học tập · Phát triển
            </span>

            <h1 className="mt-7 max-w-2xl text-4xl font-bold leading-tight tracking-tight md:text-6xl">
              Để mỗi ngày của trẻ là một ngày{" "}
              <span className="text-[#4c8060]">lớn khôn.</span>
            </h1>

            <p className="mt-6 max-w-xl text-base leading-8 text-slate-600 md:text-lg">
              Kết nối phụ huynh với người giữ trẻ, gia sư và người hướng dẫn
              kỹ năng phù hợp, giúp gia đình chủ động hơn trong hành trình
              chăm sóc và phát triển của trẻ.
            </p>

            <div className="mt-8 flex flex-wrap gap-4">
              <a
                href="#ky-nang"
                className="rounded-full bg-[#244c3b] px-6 py-3.5 font-semibold text-white transition hover:bg-[#193b2c]"
              >
                Khám phá danh mục →
              </a>
              <a
                href="#gioi-thieu"
                className="rounded-full border border-[#d9ded6] bg-white px-6 py-3.5 font-semibold transition hover:bg-[#f0f3ee]"
              >
                Tìm hiểu nền tảng
              </a>
            </div>

            <div className="mt-10 flex flex-wrap gap-x-8 gap-y-3 text-sm text-slate-600">
              <span>✓ Thông tin rõ ràng</span>
              <span>✓ Đa dạng kỹ năng</span>
              <span>✓ Hướng đến an toàn</span>
            </div>
          </div>

          <div className="relative">
            <div className="rounded-[2rem] bg-[#e8eee4] p-8 md:p-12">
              <div className="rounded-[1.5rem] bg-white p-7 shadow-sm md:p-9">
                <span className="text-sm font-medium text-[#548064]">
                  Mầm Nhỏ · Vì trẻ thơ
                </span>

                <div className="mt-7 flex h-32 items-center justify-center rounded-2xl bg-[#f5f0e4] text-6xl">
                  🌱
                </div>

                <h2 className="mt-6 text-2xl font-bold">
                  Mỗi trẻ một hành trình
                </h2>
                <p className="mt-3 leading-7 text-slate-600">
                  Tìm kiếm sự hỗ trợ phù hợp với nhu cầu chăm sóc, học tập và
                  những kỹ năng trẻ đang phát triển.
                </p>

                <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-5">
                  <span className="text-sm text-slate-500">
                    Danh mục kỹ năng
                  </span>
                  <span className="text-2xl font-bold text-[#315c44]">
                    {result.error ? "—" : result.count}
                  </span>
                </div>
              </div>
            </div>
            <div className="absolute -bottom-4 -left-3 -z-0 h-16 w-16 rounded-full bg-[#e6d9c5]" />
          </div>
        </div>
      </section>

      <section id="ky-nang" className="border-t border-[#e9e6df] bg-white">
        <div className="mx-auto max-w-7xl px-6 py-16 md:py-20">
          <div className="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
              <span className="text-sm font-semibold uppercase tracking-widest text-[#548064]">
                Khám phá
              </span>
              <h2 className="mt-3 text-3xl font-bold tracking-tight md:text-4xl">
                Danh mục kỹ năng
              </h2>
              <p className="mt-4 max-w-2xl leading-7 text-slate-600">
                Các lĩnh vực hỗ trợ chăm sóc và phát triển kỹ năng cho trẻ.
              </p>
            </div>

            {!result.error && (
              <span className="text-sm text-slate-500">
                {result.count} danh mục đang hoạt động
              </span>
            )}
          </div>

          {result.error ? (
            <div className="mt-8 rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-900">
              <h3 className="font-semibold">Chưa tải được danh mục kỹ năng</h3>
              <p className="mt-2 text-sm leading-6">
                Hãy kiểm tra Laravel có đang chạy tại cổng 8000 và biến
                LARAVEL_API_URL trong frontend/.env.local đã được thiết lập
                đúng hay chưa.
              </p>
            </div>
          ) : result.data.length === 0 ? (
            <p className="mt-8 rounded-2xl bg-[#f5f7f3] p-6 text-slate-600">
              Hiện chưa có danh mục kỹ năng nào đang hoạt động.
            </p>
          ) : (
            <div className="mt-9 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {result.data.map((category, index) => (
                <article
                  key={category.id}
                  className="group rounded-3xl border border-[#e9e6df] bg-[#fdfdfb] p-6 transition hover:-translate-y-1 hover:border-[#c6d9c9] hover:shadow-lg"
                >
                  <div className="flex items-start justify-between gap-4">
                    <span className="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#e6efe8] text-lg font-bold text-[#315c44]">
                      {String(index + 1).padStart(2, "0")}
                    </span>
                    <span className="rounded-full bg-[#f0f0e8] px-3 py-1.5 text-xs font-medium text-slate-600">
                      {groupLabels[category.nhom_ky_nang] ?? "Khác"}
                    </span>
                  </div>

                  <h3 className="mt-6 text-xl font-bold transition group-hover:text-[#376949]">
                    {category.ten}
                  </h3>

                  <p className="mt-3 min-h-14 leading-7 text-slate-600">
                    {category.mo_ta || "Khám phá các dịch vụ thuộc danh mục này."}
                  </p>
                </article>
              ))}
            </div>
          )}
        </div>
      </section>

      <footer className="border-t border-[#e9e6df] bg-[#faf9f6]">
        <div className="mx-auto flex max-w-7xl flex-col gap-3 px-6 py-8 text-sm text-slate-500 md:flex-row md:items-center md:justify-between">
          <span className="font-semibold text-slate-700">
            Mầm Nhỏ — Kết nối để chăm sóc tốt hơn
          </span>
          <span>Đồ án phát triển nền tảng kết nối chăm sóc trẻ.</span>
        </div>
      </footer>
    </main>
  );
}
