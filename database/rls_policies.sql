-- Baseline Row Level Security for Supabase.
-- Run after schema_v2_final.sql. Test policies with separate parent/caregiver accounts before deployment.
-- Core writes remain in Laravel; authenticated browser clients get only narrowly-scoped realtime access.

CREATE OR REPLACE FUNCTION public.nguoi_dung_hien_tai_id()
RETURNS BIGINT
LANGUAGE SQL
STABLE
SECURITY DEFINER
SET search_path = ''
AS $$
    SELECT nd.id FROM public.nguoi_dung nd WHERE nd.auth_id = auth.uid() LIMIT 1;
$$;

CREATE OR REPLACE FUNCTION public.la_ben_cua_don(p_don_dat_lich_id BIGINT)
RETURNS BOOLEAN
LANGUAGE SQL
STABLE
SECURITY DEFINER
SET search_path = ''
AS $$
    SELECT
      EXISTS (
        SELECT 1
        FROM public.don_dat_lich d
        JOIN public.phu_huynh p ON p.id = d.phu_huynh_id
        JOIN public.nguoi_dung nd ON nd.id = p.nguoi_dung_id
        WHERE d.id = p_don_dat_lich_id AND nd.auth_id = auth.uid()
      )
      OR EXISTS (
        SELECT 1
        FROM public.don_dat_lich d
        JOIN public.nguoi_giu_tre g ON g.id = d.nguoi_giu_tre_id
        JOIN public.nguoi_dung nd ON nd.id = g.nguoi_dung_id
        WHERE d.id = p_don_dat_lich_id AND nd.auth_id = auth.uid()
      );
$$;

CREATE OR REPLACE FUNCTION public.la_ben_cua_cuoc_tro_chuyen(p_cuoc_tro_chuyen_id BIGINT)
RETURNS BOOLEAN
LANGUAGE SQL
STABLE
SECURITY DEFINER
SET search_path = ''
AS $$
    SELECT EXISTS (
      SELECT 1
      FROM public.cuoc_tro_chuyen c
      JOIN public.phu_huynh p ON p.id = c.phu_huynh_id
      JOIN public.nguoi_dung nd_p ON nd_p.id = p.nguoi_dung_id
      JOIN public.nguoi_giu_tre g ON g.id = c.nguoi_giu_tre_id
      JOIN public.nguoi_dung nd_g ON nd_g.id = g.nguoi_dung_id
      WHERE c.id = p_cuoc_tro_chuyen_id
        AND (nd_p.auth_id = auth.uid() OR nd_g.auth_id = auth.uid())
    );
$$;

REVOKE ALL ON FUNCTION public.nguoi_dung_hien_tai_id() FROM PUBLIC;
REVOKE ALL ON FUNCTION public.la_ben_cua_don(BIGINT) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.la_ben_cua_cuoc_tro_chuyen(BIGINT) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.nguoi_dung_hien_tai_id() TO authenticated;
GRANT EXECUTE ON FUNCTION public.la_ben_cua_don(BIGINT) TO authenticated;
GRANT EXECUTE ON FUNCTION public.la_ben_cua_cuoc_tro_chuyen(BIGINT) TO authenticated;

-- Lock down every table by default. Tables without explicit policies are backend-only for browser users.
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.nguoi_dung ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.tinh_thanh ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.phuong_xa ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.phu_huynh ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.nguoi_giu_tre ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.tre_nho ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.danh_muc_ky_nang ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.ky_nang_nguoi_giu_tre ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.bang_cap_xac_thuc ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.bang_gia_dich_vu ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.lich_ranh_hang_tuan ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.lich_nghi_dot_xuat ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.don_dat_lich ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.lich_su_trang_thai_don ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.nhat_ky_ca_lam ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.nhat_ky_tep ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.giao_dich_thanh_toan ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.cuoc_tro_chuyen ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.tin_nhan ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.danh_gia_phan_hoi ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.thong_bao ENABLE ROW LEVEL SECURITY;

-- Booking: participants may read; insert/update/delete remains backend-only.
DROP POLICY IF EXISTS booking_participant_select ON public.don_dat_lich;
CREATE POLICY booking_participant_select ON public.don_dat_lich
FOR SELECT TO authenticated USING (public.la_ben_cua_don(id));

-- Care log: participants of the related booking may read the timeline; writes go through Laravel.
DROP POLICY IF EXISTS care_log_participant_select ON public.nhat_ky_ca_lam;
CREATE POLICY care_log_participant_select ON public.nhat_ky_ca_lam
FOR SELECT TO authenticated USING (public.la_ben_cua_don(don_dat_lich_id));

-- Attachments metadata: visible only to participants in the booking behind the log.
DROP POLICY IF EXISTS care_file_participant_select ON public.nhat_ky_tep;
CREATE POLICY care_file_participant_select ON public.nhat_ky_tep
FOR SELECT TO authenticated USING (
  EXISTS (
    SELECT 1 FROM public.nhat_ky_ca_lam l
    WHERE l.id = nhat_ky_ca_lam_id
      AND public.la_ben_cua_don(l.don_dat_lich_id)
  )
);

-- Chat: participants can read their own conversation; only they can insert as themselves.
DROP POLICY IF EXISTS conversation_participant_select ON public.cuoc_tro_chuyen;
CREATE POLICY conversation_participant_select ON public.cuoc_tro_chuyen
FOR SELECT TO authenticated USING (public.la_ben_cua_cuoc_tro_chuyen(id));

DROP POLICY IF EXISTS message_participant_select ON public.tin_nhan;
CREATE POLICY message_participant_select ON public.tin_nhan
FOR SELECT TO authenticated USING (public.la_ben_cua_cuoc_tro_chuyen(cuoc_tro_chuyen_id));

DROP POLICY IF EXISTS message_participant_insert ON public.tin_nhan;
CREATE POLICY message_participant_insert ON public.tin_nhan
FOR INSERT TO authenticated WITH CHECK (
  nguoi_dung_id = public.nguoi_dung_hien_tai_id()
  AND public.la_ben_cua_cuoc_tro_chuyen(cuoc_tro_chuyen_id)
);

-- Notification: each app user can read only their own notifications; status updates go through Laravel.
DROP POLICY IF EXISTS notification_owner_select ON public.thong_bao;
CREATE POLICY notification_owner_select ON public.thong_bao
FOR SELECT TO authenticated USING (nguoi_dung_id = public.nguoi_dung_hien_tai_id());

-- No direct policies are intentionally added for KYC, children, profiles, prices, availability, payments,
-- reviews, status history, or admin tables. Access these through authorized Laravel endpoints.
