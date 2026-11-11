import { ShieldCheck } from "lucide-react";
import type { Metadata } from "next";
import { PageContainer } from "@/components/layout/AppFrame";
import { CancelPolicyTable } from "@/components/ui/CancelPolicyTable";
import { Card } from "@/components/ui/Card";

export const metadata: Metadata = { title: "Chính sách hủy lịch & hoàn tiền" };

/** 05 §4.1 Footer → trang công khai; nội dung theo 09 §5. */
export default function CancelPolicyPage() {
  return (
    <PageContainer className="flex max-w-4xl flex-col gap-6">
      <h1 className="text-3xl sm:text-4xl">Chính sách hủy lịch & hoàn tiền</h1>

      <Card className="flex gap-4 border-teal-200 bg-teal-50">
        <ShieldCheck aria-hidden className="size-8 shrink-0 text-teal-600" />
        <div>
          <p className="text-lg font-bold text-slate-900">Tiền được CareNest giữ an toàn</p>
          <p className="mt-1">
            Khi bạn thanh toán, tiền chưa chuyển ngay cho người giữ trẻ. CareNest giữ khoản tiền này đến khi ca làm kết thúc và bạn xác nhận hoàn tất
            (hoặc sau 24 giờ nếu bạn không báo sự cố). Nếu có khiếu nại, tiền tiếp tục được giữ cho đến khi CareNest xử lý xong.
          </p>
        </div>
      </Card>

      <section className="flex flex-col gap-3">
        <h2 className="text-2xl">Khi phụ huynh hủy lịch</h2>
        <CancelPolicyTable />
        <p className="text-slate-600">
          Ví dụ: ca 3 giờ × 120.000 đ = 360.000 đ đã thanh toán đủ, hủy trước giờ bắt đầu 6 giờ → phí hủy 15% = 54.000 đ, bạn được hoàn 306.000 đ.
        </p>
      </section>

      <section className="flex flex-col gap-3">
        <h2 className="text-2xl">Khi người giữ trẻ hoặc CareNest hủy</h2>
        <ul className="flex list-disc flex-col gap-2 pl-6">
          <li>Người giữ trẻ hủy đơn đã nhận, hoặc không đến ca làm: bạn được <strong>hoàn 100%</strong>.</li>
          <li>Người giữ trẻ từ chối hoặc không phản hồi kịp: bạn được hoàn 100% số tiền đã trả (nếu có).</li>
          <li>CareNest hủy do sự cố: bạn được hoàn 100%.</li>
        </ul>
      </section>

      <section className="flex flex-col gap-3">
        <h2 className="text-2xl">Nhận tiền hoàn ở đâu?</h2>
        <p>
          Bạn chọn khi hủy: <strong>hoàn vào ví CareNest</strong> (có ngay, dùng cho lần đặt sau hoặc rút về ngân hàng) hoặc
          <strong> hoàn về tài khoản ngân hàng</strong> (1–3 ngày làm việc).
        </p>
      </section>
    </PageContainer>
  );
}
