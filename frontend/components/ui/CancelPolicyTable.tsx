import { cn } from "./cn";

/** 09 §5.1 — 3 bậc phí hủy khi phụ huynh hủy (bậc A "chưa chấp nhận" = miễn phí, gộp với bậc đầu). */
export type BacHuy = "A" | "B" | "C" | "D";

const BAC: { bac: BacHuy[]; thoiDiem: string; phi: string; nhanLai: string }[] = [
  { bac: ["A", "B"], thoiDiem: "Chưa được nhận, hoặc còn từ 24 giờ trở lên", phi: "Miễn phí", nhanLai: "100% số tiền đã trả" },
  { bac: ["C"], thoiDiem: "Còn từ 4 đến dưới 24 giờ", phi: "15% tổng tiền ca", nhanLai: "Phần còn lại" },
  { bac: ["D"], thoiDiem: "Còn dưới 4 giờ, quá hạn trả phần còn lại, hoặc phụ huynh vắng mặt", phi: "30% tổng tiền ca", nhanLai: "Phần còn lại" },
];

export function CancelPolicyTable({ hienTai }: { hienTai?: BacHuy }) {
  return (
    <div className="overflow-hidden rounded-2xl border border-slate-200">
      <div className="hidden grid-cols-3 bg-slate-50 px-4 py-3 text-sm font-bold text-slate-700 sm:grid">
        <span>Thời điểm hủy (so với giờ bắt đầu)</span>
        <span>Phí hủy</span>
        <span>Phụ huynh nhận lại</span>
      </div>
      <ul className="divide-y divide-slate-200">
        {BAC.map((b) => {
          const dang = hienTai != null && b.bac.includes(hienTai);
          return (
            <li key={b.thoiDiem} className={cn("grid gap-1 px-4 py-3 sm:grid-cols-3 sm:gap-4", dang ? "bg-orange-50 ring-2 ring-inset ring-orange-300" : "bg-white")}>
              <span className="font-medium text-slate-900">
                {b.thoiDiem}
                {dang && <span className="ml-2 rounded-full bg-orange-600 px-2 py-0.5 text-xs font-bold text-white">Bạn đang ở mức này</span>}
              </span>
              <span className={cn("font-semibold", b.phi === "Miễn phí" ? "text-green-700" : "text-orange-700")}>
                <span className="text-sm font-normal text-slate-500 sm:hidden">Phí hủy: </span>{b.phi}
              </span>
              <span><span className="text-sm text-slate-500 sm:hidden">Nhận lại: </span>{b.nhanLai}</span>
            </li>
          );
        })}
      </ul>
      <p className="border-t border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
        Phí tính trên tổng tiền ca và không vượt quá số tiền bạn đã trả. Người giữ trẻ hủy, không đến, hoặc CareNest hủy → bạn được hoàn 100%.
      </p>
    </div>
  );
}
