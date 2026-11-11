"use client";

import { useState } from "react";
import { Badge } from "@/components/ui/Badge";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { Pagination } from "@/components/ui/Pagination";
import { StarRating } from "@/components/ui/StarRating";
import { EmptyState, ErrorState, LoadingState } from "@/components/ui/States";
import { useApi } from "@/hooks/useApi";
import { formatDate } from "@/lib/format";
import type { MyReview, PageMeta } from "@/lib/types";

export function CaregiverReviewsView() {
  const [trang, setTrang] = useState(1);
  const ds = useApi<{ data: MyReview[]; meta: PageMeta & { diem_trung_binh?: number } }>("reviews/mine", { page: trang });

  if (ds.error) return <ErrorState message={ds.error} retry={<Button onClick={ds.reload}>Thử lại</Button>} />;
  if (!ds.data) return <LoadingState />;
  const { data, meta } = ds.data;
  const tb = meta.diem_trung_binh ?? 0;

  return (
    <div className="flex flex-col gap-5">
      <Card className="flex flex-col items-center gap-2 text-center sm:flex-row sm:gap-6 sm:text-left">
        <p className="text-5xl font-bold text-slate-900">{meta.total > 0 ? tb.toFixed(1) : "—"}</p>
        <div>
          <StarRating value={tb} size={28} />
          <p className="mt-1 text-slate-600">{meta.total > 0 ? `${meta.total} đánh giá từ phụ huynh` : "Chưa có đánh giá nào"}</p>
        </div>
      </Card>
      {data.length === 0 ? (
        <EmptyState title="Chưa có đánh giá" description="Phụ huynh đánh giá sau khi hợp đồng (ca lẻ hoặc cả lịch định kỳ) kết thúc." />
      ) : (
        <ul className="flex flex-col gap-4">
          {data.map((r) => (
            <li key={r.id}>
              <Card>
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <span className="flex items-center gap-3">
                    <StarRating value={r.diem_tong} size={22} />
                    <span className="font-bold text-slate-900">{r.ten_phu_huynh}</span>
                  </span>
                  <span className="flex items-center gap-2 text-sm text-slate-500">
                    {r.lich_dinh_ky_id ? <Badge mau="indigo">Lịch định kỳ</Badge> : r.don_dat_lich_id ? <span>Ca #{r.don_dat_lich_id}</span> : null}
                    {formatDate(r.created_at)}
                  </span>
                </div>
                {r.nhan_xet && <p className="mt-2 text-slate-700">{r.nhan_xet}</p>}
                <p className="mt-2 flex flex-wrap gap-x-4 text-sm text-slate-600">
                  <span>An toàn: <strong>{r.diem_an_toan}/5</strong></span>
                  <span>Chuyên môn: <strong>{r.diem_chuyen_mon}/5</strong></span>
                  <span>Thái độ: <strong>{r.diem_thai_do}/5</strong></span>
                </p>
              </Card>
            </li>
          ))}
        </ul>
      )}
      <Pagination page={meta.current_page} lastPage={meta.last_page} onChange={setTrang} />
    </div>
  );
}
