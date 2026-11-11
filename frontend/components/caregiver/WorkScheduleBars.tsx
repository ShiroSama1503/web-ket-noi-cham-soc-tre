import { THU } from "@/lib/labels";
import { phut } from "@/lib/need";
import type { WorkSchedule } from "@/lib/types";
import { cn } from "@/components/ui/cn";

/**
 * "Thời gian có thể làm việc" (05 §6.2) — mỗi thứ một dòng, thanh ngang 06:00–24:00 tô xanh lá
 * khung làm việc, giờ bằng chữ bên phải. Có `canThu` + `canKhung` → vẽ viền cam khung phụ huynh cần.
 * Dùng chung: hồ sơ chi tiết, trang so sánh (cùng trục giờ), hồ sơ người giữ trẻ.
 */
const TRUC_BD = 360;
const TRUC_KT = 1440;
const MOC = [6, 9, 12, 15, 18, 21, 24];

const phanTram = (m: number) => `${((Math.min(Math.max(m, TRUC_BD), TRUC_KT) - TRUC_BD) / (TRUC_KT - TRUC_BD)) * 100}%`;

export function WorkScheduleBars({
  khungGio, canThu = [], canKhung = null, compact = false,
}: {
  khungGio: WorkSchedule["khung_gio"];
  canThu?: number[];
  canKhung?: [number, number] | null;
  compact?: boolean;
}) {
  return (
    <div className="flex flex-col gap-2">
      <div aria-hidden className={cn("relative ml-14 h-5 text-xs text-slate-500", !compact && "sm:mr-48")}>
        {MOC.map((h) => (
          <span key={h} className="absolute -translate-x-1/2" style={{ left: phanTram(h * 60) }}>{h}h</span>
        ))}
      </div>
      {[1, 2, 3, 4, 5, 6, 7].map((thu) => {
        const ds = khungGio.filter((k) => k.thu === thu);
        const chu = ds.length ? ds.map((k) => `${k.bat_dau}–${k.ket_thuc}`).join(", ") : "Không làm việc";
        const can = canThu.includes(thu);
        return (
          <div key={thu} className={cn("flex flex-col gap-1", !compact && "sm:flex-row sm:items-center sm:gap-0")}>
            <div className="flex min-w-0 flex-1 items-center gap-2">
              <span className="w-12 shrink-0 text-sm font-semibold text-slate-800">{THU[thu].ngan === "CN" ? "CN" : `Thứ ${thu + 1}`}</span>
              <div className="relative h-6 flex-1 overflow-hidden rounded-lg bg-slate-100" role="img" aria-label={`${THU[thu].day}: ${chu}`}>
                {MOC.slice(1, -1).map((h) => (
                  <span key={h} aria-hidden className="absolute inset-y-0 w-px bg-white" style={{ left: phanTram(h * 60) }} />
                ))}
                {ds.map((k) => {
                  const bd = phut(k.bat_dau);
                  const kt = phut(k.ket_thuc);
                  return (
                    <span
                      key={k.bat_dau}
                      className="absolute inset-y-0 rounded-md bg-green-500"
                      style={{ left: phanTram(bd), width: `calc(${phanTram(kt)} - ${phanTram(bd)})` }}
                    />
                  );
                })}
                {can && (
                  <span
                    aria-hidden
                    className="absolute inset-y-0 rounded-md border-[3px] border-orange-500"
                    style={canKhung ? { left: phanTram(canKhung[0]), width: `calc(${phanTram(canKhung[1])} - ${phanTram(canKhung[0])})` } : { left: 0, right: 0 }}
                  />
                )}
              </div>
            </div>
            <span className={cn("pl-14 text-sm", ds.length ? "text-slate-700" : "text-slate-500", !compact && "sm:w-48 sm:shrink-0 sm:pl-3")}>{chu}</span>
          </div>
        );
      })}
    </div>
  );
}
