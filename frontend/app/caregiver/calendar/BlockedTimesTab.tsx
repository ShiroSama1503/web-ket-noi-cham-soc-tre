"use client";

import { CalendarPlus, Trash2 } from "lucide-react";
import { io } from "next/cache";
import { use, useState, type FormEvent } from "react";
import { Banner } from "@/components/ui/Banner";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { ConfirmDialog } from "@/components/ui/ConfirmDialog";
import { Input, Textarea } from "@/components/ui/Field";
import { EmptyState, ErrorState, Skeleton } from "@/components/ui/States";
import { useApi } from "@/hooks/useApi";
import { ApiError, apiFetch } from "@/lib/api";
import { formatDate, formatDateTime, todayVN } from "@/lib/format";
import type { BlockedTime } from "@/lib/types";

/** Tab "Ngày nghỉ" (05 §7.3). */
export function BlockedTimesTab() {
  use(io());
  const ds = useApi<{ data: BlockedTime[] }>("caregiver/blocked-times");
  const [caNgay, setCaNgay] = useState(true);
  const [tu, setTu] = useState("");
  const [den, setDen] = useState("");
  const [lyDo, setLyDo] = useState("");
  const [loi, setLoi] = useState<Record<string, string | undefined>>({});
  const [loiChung, setLoiChung] = useState<string | null>(null);
  const [thongBao, setThongBao] = useState<string | null>(null);
  const [dangGui, setDangGui] = useState(false);
  const [xoa, setXoa] = useState<BlockedTime | null>(null);
  const [dangXoa, setDangXoa] = useState(false);
  const [loiXoa, setLoiXoa] = useState<string>();

  const them = async (e: FormEvent) => {
    e.preventDefault();
    setLoi({}); setLoiChung(null);
    if (!tu) return setLoi({ thoi_gian_bat_dau: "Vui lòng chọn thời gian bắt đầu nghỉ." });
    if (!caNgay && !den) return setLoi({ thoi_gian_ket_thuc: "Vui lòng chọn thời gian kết thúc nghỉ." });
    if (den && den < tu) return setLoi({ thoi_gian_ket_thuc: "Thời gian kết thúc phải sau thời gian bắt đầu." });
    setDangGui(true);
    try {
      const r = await apiFetch<{ message: string; data: BlockedTime }>("caregiver/blocked-times", {
        body: { thoi_gian_bat_dau: tu.replace("T", " "), thoi_gian_ket_thuc: den ? den.replace("T", " ") : null, ca_ngay: caNgay, ly_do: lyDo.trim() || null },
      });
      setThongBao(r.message);
      setTu(""); setDen(""); setLyDo("");
      ds.reload();
    } catch (err) {
      if (err instanceof ApiError && Object.keys(err.errors).length) setLoi(Object.fromEntries(Object.keys(err.errors).map((k) => [k, err.field(k)])));
      else setLoiChung(err instanceof ApiError ? err.message : "Không thêm được ngày nghỉ.");
    } finally {
      setDangGui(false);
    }
  };

  const xacNhanXoa = async () => {
    if (!xoa) return;
    setDangXoa(true); setLoiXoa(undefined);
    try {
      const r = await apiFetch<{ message: string }>(`caregiver/blocked-times/${xoa.id}`, { method: "DELETE" });
      ds.setData((d) => ({ data: d.data.filter((x) => x.id !== xoa.id) }));
      setThongBao(r.message);
      setXoa(null);
    } catch (e) {
      setLoiXoa(e instanceof ApiError ? e.message : "Không xóa được.");
    } finally {
      setDangXoa(false);
    }
  };

  const hienThi = (b: BlockedTime) =>
    b.ca_ngay
      ? (() => {
          const a = formatDate(b.thoi_gian_bat_dau);
          const z = formatDate(b.thoi_gian_ket_thuc);
          return a === z ? `Cả ngày ${a}` : `Cả ngày ${a} → ${z}`;
        })()
      : `${formatDateTime(b.thoi_gian_bat_dau)} → ${formatDateTime(b.thoi_gian_ket_thuc)}`;

  return (
    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
      <Card>
        <h2 className="mb-4 text-2xl">Thêm ngày nghỉ</h2>
        <form onSubmit={them} className="flex flex-col gap-5" noValidate>
          {thongBao && <Banner tone="success" onClose={() => setThongBao(null)}>{thongBao}</Banner>}
          {loiChung && <Banner tone="error">{loiChung}</Banner>}
          <label className="flex cursor-pointer items-center gap-3 font-semibold text-slate-800">
            <input type="checkbox" className="size-5 accent-teal-600" checked={caNgay} onChange={(e) => { setCaNgay(e.target.checked); setTu(""); setDen(""); }} />
            Nghỉ cả ngày
          </label>
          <div className="grid gap-5 sm:grid-cols-2">
            <Input label="Từ" required type={caNgay ? "date" : "datetime-local"} min={caNgay ? todayVN() : `${todayVN()}T00:00`} value={tu} onChange={(e) => setTu(e.target.value)} error={loi.thoi_gian_bat_dau} />
            <Input label="Đến" required={!caNgay} type={caNgay ? "date" : "datetime-local"} min={tu || undefined} value={den} onChange={(e) => setDen(e.target.value)} error={loi.thoi_gian_ket_thuc} hint={caNgay ? "Bỏ trống nếu chỉ nghỉ 1 ngày." : undefined} />
          </div>
          <Textarea label="Lý do" rows={2} maxLength={500} value={lyDo} onChange={(e) => setLyDo(e.target.value)} error={loi.ly_do} hint="Không bắt buộc. Phụ huynh không thấy lý do." />
          <p className="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Các yêu cầu đặt lịch đang chờ trong khoảng nghỉ sẽ được từ chối tự động. Không thể nghỉ trùng ca đã nhận.</p>
          <Button type="submit" icon={<CalendarPlus className="size-5" />} loading={dangGui} loadingText="Đang thêm...">Thêm ngày nghỉ</Button>
        </form>
      </Card>

      <section className="flex flex-col gap-3">
        <h2 className="text-2xl">Khoảng nghỉ sắp tới</h2>
        {ds.error ? (
          <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />
        ) : ds.loading ? (
          <Skeleton className="h-24" />
        ) : ds.data!.data.length === 0 ? (
          <EmptyState title="Chưa có ngày nghỉ nào sắp tới" />
        ) : (
          <ul className="flex flex-col gap-3">
            {ds.data!.data.map((b) => (
              <li key={b.id} className="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                <div className="flex-1">
                  <p className="font-semibold text-slate-900">{hienThi(b)}</p>
                  <p className="text-sm text-slate-600">{b.ly_do || "Không có lý do"}</p>
                </div>
                <Button variant="dangerSoft" size="sm" icon={<Trash2 className="size-4" />} onClick={() => { setLoiXoa(undefined); setXoa(b); }}>Xóa</Button>
              </li>
            ))}
          </ul>
        )}
      </section>

      <ConfirmDialog
        open={xoa !== null}
        title="Xóa khoảng nghỉ này?"
        description={xoa ? `${hienThi(xoa)} — phụ huynh sẽ lại đặt được lịch trong thời gian này.` : undefined}
        cancelText="Giữ lại"
        confirmText="Đồng ý xóa"
        loading={dangXoa}
        error={loiXoa}
        onCancel={() => setXoa(null)}
        onConfirm={xacNhanXoa}
      />
    </div>
  );
}
