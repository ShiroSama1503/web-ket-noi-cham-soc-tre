"use client";

import { useEffect, useState } from "react";
import { apiFetch } from "@/lib/api";
import type { Listed, Province, Ward } from "@/lib/types";

/** Danh sách tỉnh + phường theo tỉnh đang chọn (04 §2.1). */
export function useLocations(provinceId: string) {
  const [tinh, setTinh] = useState<Province[]>([]);
  const [phuong, setPhuong] = useState<{ tinh: string; ds: Ward[] }>({ tinh: "", ds: [] });

  useEffect(() => {
    apiFetch<Listed<Province>>("locations/provinces").then((r) => setTinh(r.data)).catch(() => undefined);
  }, []);

  useEffect(() => {
    if (!provinceId) return;
    apiFetch<Listed<Ward>>("locations/wards", { query: { province_id: provinceId } })
      .then((r) => setPhuong({ tinh: provinceId, ds: r.data }))
      .catch(() => undefined);
  }, [provinceId]);

  return { tinh, phuong: phuong.tinh === provinceId ? phuong.ds : [] };
}
