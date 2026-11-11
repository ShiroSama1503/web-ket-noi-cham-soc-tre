"use client";

import { FileText, ImagePlus, Trash2, Upload } from "lucide-react";
import Link from "next/link";
import { useEffect, useState } from "react";
import { KycBanner } from "@/components/caregiver/KycBanner";
import { Badge } from "@/components/ui/Badge";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { ErrorState, LoadingState } from "@/components/ui/States";
import { cn } from "@/components/ui/cn";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiUpload } from "@/lib/api";
import { formatDateTime } from "@/lib/format";
import { LOAI_GIAY_TO, TRANG_THAI_DUYET } from "@/lib/labels";
import type { CaregiverProfileResponse, KycInfo } from "@/lib/types";

const MB = 1024 * 1024;

/** Kiểm tra ảnh CCCD trên client (05 §7.9): JPG/PNG, ≤ 5 MB, cạnh ngắn ≥ 600px. */
async function kiemTraCccd(f: File): Promise<string | null> {
  if (!["image/jpeg", "image/png"].includes(f.type)) return "Chỉ nhận ảnh JPG hoặc PNG.";
  if (f.size > 5 * MB) return "Ảnh không được lớn hơn 5 MB.";
  try {
    const bmp = await createImageBitmap(f);
    const ngan = Math.min(bmp.width, bmp.height);
    bmp.close();
    if (ngan < 600) return "Ảnh quá nhỏ hoặc mờ, vui lòng chụp lại.";
  } catch {
    return "Không đọc được ảnh, vui lòng chọn ảnh khác.";
  }
  return null;
}

interface ChungChi { file: File; loai: "BANG_CAP" | "CHUNG_CHI"; kyNang: string }

export function KycView() {
  const kyc = useApi<{ data: KycInfo }>("caregiver/kyc");
  const hoSo = useApi<CaregiverProfileResponse>("caregiver/profile");
  const [truoc, setTruoc] = useState<File | null>(null);
  const [sau, setSau] = useState<File | null>(null);
  const [loiAnh, setLoiAnh] = useState<{ truoc?: string; sau?: string; cc?: string }>({});
  const [chungChi, setChungChi] = useState<ChungChi[]>([]);
  const [tienTrinh, setTienTrinh] = useState<number | null>(null);
  const [loi, setLoi] = useState<string | null>(null);
  const [thanhCong, setThanhCong] = useState<string | null>(null);

  if (kyc.error) return <ErrorState message={kyc.error} retry={<Button onClick={kyc.reload}>Thử lại</Button>} />;
  if (!kyc.data) return <LoadingState />;
  const info = kyc.data.data;
  const kyNang = hoSo.data?.data.skills ?? [];
  const duocNop = info.status === "NOT_SUBMITTED" || info.status === "REJECTED";
  const biTuChoi = info.documents.filter((d) => d.trang_thai_duyet === "REJECTED");
  const dangGui = tienTrinh !== null;

  const chonCccd = async (mat: "truoc" | "sau", f: File | undefined) => {
    if (!f) return;
    const l = await kiemTraCccd(f);
    setLoiAnh((x) => ({ ...x, [mat]: l ?? undefined }));
    if (l) return;
    if (mat === "truoc") setTruoc(f); else setSau(f);
  };

  const themChungChi = (files: FileList | null) => {
    if (!files) return;
    const moi: ChungChi[] = [];
    let l: string | undefined;
    for (const f of Array.from(files)) {
      if (!["image/jpeg", "image/png", "application/pdf"].includes(f.type)) { l = `“${f.name}”: chỉ nhận ảnh JPG/PNG hoặc PDF.`; continue; }
      if (f.size > 10 * MB) { l = `“${f.name}” lớn hơn 10 MB.`; continue; }
      moi.push({ file: f, loai: "CHUNG_CHI", kyNang: "" });
    }
    const tong = [...chungChi, ...moi];
    if (tong.length > 5) l = "Tối đa 5 bằng cấp / chứng chỉ.";
    setChungChi(tong.slice(0, 5));
    setLoiAnh((x) => ({ ...x, cc: l }));
  };

  const gui = async () => {
    if (!truoc || !sau) return;
    setLoi(null);
    const fd = new FormData();
    fd.append("cccd_front", truoc);
    fd.append("cccd_back", sau);
    chungChi.forEach((c, i) => {
      fd.append(`certificates[${i}]`, c.file);
      fd.append(`certificate_types[${i}]`, c.loai);
      if (c.kyNang) fd.append(`certificate_skill_ids[${i}]`, c.kyNang);
    });
    setTienTrinh(0);
    try {
      await apiUpload("caregiver/kyc", fd, setTienTrinh);
      setThanhCong("Hồ sơ đã được gửi thành công! Chúng tôi sẽ kiểm tra trong vòng 24 giờ.");
      setTruoc(null); setSau(null); setChungChi([]);
      kyc.reload();
      window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (e) {
      if (e instanceof ApiError && Object.keys(e.errors).length) setLoi(Object.values(e.errors).flat().join(" "));
      else setLoi(e instanceof ApiError ? e.message : "Không gửi được hồ sơ.");
    } finally {
      setTienTrinh(null);
    }
  };

  return (
    <div className="flex flex-col gap-6">
      {thanhCong && <Banner tone="success" onClose={() => setThanhCong(null)}>{thanhCong}</Banner>}
      <KycBanner status={info.status} lyDo={info.ly_do_huy_xac_minh} action={false}>
        {info.status === "REJECTED" && biTuChoi.length > 0 && (
          <ul className="mt-2 list-disc pl-5">
            {biTuChoi.map((d) => <li key={d.id}><strong>{LOAI_GIAY_TO[d.loai_giay_to]}</strong>: {d.ly_do_tu_choi ?? "Không đạt yêu cầu"}</li>)}
          </ul>
        )}
      </KycBanner>

      {duocNop && (
        <>
          {/* Khối 1 */}
          <Card>
            <h2 className="text-2xl">1. Ảnh CCCD / CMND hai mặt</h2>
            <p className="mt-1 text-slate-600">Đặt thẻ ngay ngắn trên nền phẳng, đủ sáng, không lóa, thấy rõ 4 góc. JPG/PNG, tối đa 5 MB.</p>
            <div className="mt-4 grid gap-4 sm:grid-cols-2">
              <AnhCccd nhan="Mặt trước" file={truoc} loi={loiAnh.truoc} onChon={(f) => chonCccd("truoc", f)} onXoa={() => setTruoc(null)} disabled={dangGui} />
              <AnhCccd nhan="Mặt sau" file={sau} loi={loiAnh.sau} onChon={(f) => chonCccd("sau", f)} onXoa={() => setSau(null)} disabled={dangGui} />
            </div>
          </Card>

          {/* Khối 2 */}
          <Card>
            <h2 className="text-2xl">2. Vai trò chuyên môn</h2>
            <p className="mt-1 text-slate-700">
              Vai trò chuyên môn được thể hiện qua <Link href="/caregiver/profile#ky-nang" className="font-semibold text-teal-700 underline">Kỹ năng trong hồ sơ</Link>. Gợi ý:
            </p>
            <div className="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
              {["👶 Chuyên giữ trẻ", "📚 Gia sư tiểu học", "🏊 Huấn luyện viên bơi lội/võ thuật", "🎨 Gia sư năng khiếu"].map((v) => (
                <span key={v} className="rounded-2xl bg-slate-50 p-3 text-center font-medium text-slate-700">{v}</span>
              ))}
            </div>
          </Card>

          {/* Khối 3 */}
          <Card>
            <h2 className="text-2xl">3. Bằng cấp & Chứng chỉ <span className="text-base font-normal text-slate-500">(không bắt buộc)</span></h2>
            <p className="mt-1 text-slate-600">Tối đa 5 file ảnh hoặc PDF, mỗi file ≤ 10 MB.</p>
            <ul className="mt-4 flex flex-col gap-3">
              {chungChi.map((c, i) => (
                <li key={`${c.file.name}-${i}`} className="flex flex-col gap-3 rounded-2xl border border-slate-200 p-3 sm:flex-row sm:items-center">
                  <span className="flex min-w-0 flex-1 items-center gap-2 font-medium text-slate-800"><FileText aria-hidden className="size-5 shrink-0 text-slate-500" /><span className="truncate">{c.file.name}</span></span>
                  <select aria-label="Loại giấy tờ" value={c.loai} disabled={dangGui} onChange={(e) => setChungChi((ds) => ds.map((x, j) => (j === i ? { ...x, loai: e.target.value as ChungChi["loai"] } : x)))} className="h-12 rounded-xl border-2 border-slate-200 px-3">
                    <option value="BANG_CAP">Bằng cấp</option>
                    <option value="CHUNG_CHI">Chứng chỉ</option>
                  </select>
                  <select aria-label="Kỹ năng liên quan" value={c.kyNang} disabled={dangGui} onChange={(e) => setChungChi((ds) => ds.map((x, j) => (j === i ? { ...x, kyNang: e.target.value } : x)))} className="h-12 rounded-xl border-2 border-slate-200 px-3">
                    <option value="">Không gắn kỹ năng</option>
                    {kyNang.map((k) => <option key={k.id} value={k.id}>{k.ten}</option>)}
                  </select>
                  <button type="button" aria-label={`Bỏ ${c.file.name}`} disabled={dangGui} onClick={() => setChungChi((ds) => ds.filter((_, j) => j !== i))} className="grid size-12 place-items-center rounded-xl text-rose-600 hover:bg-rose-50"><Trash2 className="size-5" /></button>
                </li>
              ))}
            </ul>
            {chungChi.length < 5 && (
              <label className={cn("mt-3 flex h-12 w-fit cursor-pointer items-center gap-2 rounded-xl border-2 border-dashed border-slate-300 px-4 font-semibold text-slate-700 hover:border-teal-500", dangGui && "pointer-events-none opacity-50")}>
                <Upload aria-hidden className="size-5" /> Thêm file
                <input type="file" accept="image/jpeg,image/png,application/pdf" multiple className="sr-only" onChange={(e) => { themChungChi(e.target.files); e.target.value = ""; }} />
              </label>
            )}
            {loiAnh.cc && <p role="alert" className="mt-2 text-sm font-medium text-rose-600">{loiAnh.cc}</p>}
          </Card>

          {loi && <Banner tone="error">{loi}</Banner>}
          {tienTrinh !== null && (
            <div role="progressbar" aria-valuenow={tienTrinh} aria-valuemin={0} aria-valuemax={100} aria-label="Tiến trình tải lên">
              <p className="mb-1 font-semibold text-slate-700">Đang tải lên… {tienTrinh}%</p>
              <div className="h-3 overflow-hidden rounded-full bg-slate-200"><div className="h-full bg-teal-600 transition-all" style={{ width: `${tienTrinh}%` }} /></div>
            </div>
          )}
          <Button size="lg" disabled={!truoc || !sau} loading={dangGui} loadingText="Đang gửi hồ sơ..." onClick={gui}>Gửi hồ sơ xác thực</Button>
          {(!truoc || !sau) && <p className="-mt-3 text-sm text-slate-500">Cần đủ ảnh 2 mặt CCCD để gửi.</p>}
        </>
      )}

      {info.documents.length > 0 && (
        <Card>
          <h2 className="mb-3 text-2xl">Giấy tờ đã nộp</h2>
          <ul className="divide-y divide-slate-100">
            {info.documents.map((d) => (
              <li key={d.id} className="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <p className="font-semibold text-slate-900">{LOAI_GIAY_TO[d.loai_giay_to]}</p>
                  <p className="text-sm text-slate-500">{d.ten_giay_to} · nộp {formatDateTime(d.created_at)}</p>
                  {d.ly_do_tu_choi && <p className="text-sm text-rose-700">Lý do: {d.ly_do_tu_choi}</p>}
                </div>
                <Badge mau={TRANG_THAI_DUYET[d.trang_thai_duyet].mau}>{TRANG_THAI_DUYET[d.trang_thai_duyet].nhan}</Badge>
              </li>
            ))}
          </ul>
        </Card>
      )}

      <p className="text-sm text-slate-500">Chỉ dùng dữ liệu giả khi demo. Giấy tờ được lưu riêng tư, chỉ quản trị viên xem được qua liên kết có thời hạn.</p>
    </div>
  );
}

function AnhCccd({ nhan, file, loi, onChon, onXoa, disabled }: { nhan: string; file: File | null; loi?: string; onChon: (f: File | undefined) => void; onXoa: () => void; disabled: boolean }) {
  const [url, setUrl] = useState<string | null>(null);
  useEffect(() => {
    if (!file) return;
    const u = URL.createObjectURL(file);
    // eslint-disable-next-line react-hooks/set-state-in-effect -- đồng bộ object URL với file (tài nguyên trình duyệt)
    setUrl(u);
    return () => URL.revokeObjectURL(u);
  }, [file]);

  return (
    <div>
      <p className="mb-2 font-semibold text-slate-800">{nhan}<span className="text-rose-600" aria-hidden>*</span></p>
      {file && url ? (
        <div className="relative overflow-hidden rounded-2xl border-2 border-teal-500">
          {/* eslint-disable-next-line @next/next/no-img-element -- ảnh xem trước cục bộ (blob:) */}
          <img src={url} alt={`Xem trước CCCD ${nhan.toLowerCase()}`} className="aspect-[1.58] w-full object-cover" />
          <button type="button" onClick={onXoa} disabled={disabled} className="absolute right-2 top-2 rounded-xl bg-white/95 px-3 py-2 text-sm font-semibold text-rose-700 shadow">Chọn lại</button>
        </div>
      ) : (
        <label className={cn("flex aspect-[1.58] cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed bg-slate-50 p-4 text-center text-slate-600 hover:border-teal-500", loi ? "border-rose-300" : "border-slate-300")}>
          <span aria-hidden className="grid h-16 w-24 place-items-center rounded-lg border-2 border-slate-300 bg-white"><ImagePlus className="size-7 text-slate-400" /></span>
          <span className="font-semibold">Chọn ảnh {nhan.toLowerCase()}</span>
          <span className="text-sm">Đặt thẻ nằm gọn trong khung</span>
          <input type="file" accept="image/jpeg,image/png" capture="environment" className="sr-only" disabled={disabled} onChange={(e) => { onChon(e.target.files?.[0]); e.target.value = ""; }} />
        </label>
      )}
      {loi && <p role="alert" className="mt-2 text-sm font-medium text-rose-600">{loi}</p>}
    </div>
  );
}
