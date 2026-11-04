-- =============================================================================
-- Migration: thêm địa chỉ chăm sóc riêng cho từng đơn đặt lịch
-- Bảng:      public.don_dat_lich
-- Ngày:      2026-11-05
-- Trạng thái: CHỜ TRƯỞNG NHÓM DUYỆT trước khi chạy trên Supabase (SQL Editor).
--
-- Lý do:
--   Trước đây địa chỉ của ca làm lấy từ hồ sơ phụ huynh (phu_huynh.dia_chi_chi_tiet).
--   - Phụ huynh không đặt được ca ở địa chỉ khác (nhà ông bà, nhà người thân...).
--   - Khi phụ huynh sửa địa chỉ hồ sơ, mọi đơn cũ cũng "đổi" địa chỉ theo.
--   Giống các cột *_snapshot về giá, địa chỉ được chụp lại tại thời điểm đặt lịch.
--
-- An toàn khi chạy:
--   - Chạy được nhiều lần (IF NOT EXISTS / kiểm tra constraint trước khi thêm).
--   - Chỉ thêm cột cho phép NULL + điền dữ liệu cho đơn cũ; không xóa hay đổi cột nào.
--   - Backend đã tự nhận biết cột này: trước khi chạy migration, API vẫn hoạt động
--     theo cách cũ (địa chỉ ghi vào ghi chú, đọc từ hồ sơ phụ huynh).
-- =============================================================================

BEGIN;

-- 1. Thêm cột (NULL được: các đơn cũ có thể không xác định được địa chỉ).
ALTER TABLE public.don_dat_lich
    ADD COLUMN IF NOT EXISTS dia_chi_cham_soc VARCHAR(255) NULL;

COMMENT ON COLUMN public.don_dat_lich.dia_chi_cham_soc IS
    'Địa chỉ chăm sóc của ca làm, chụp lại tại thời điểm đặt lịch (không đổi khi phụ huynh sửa hồ sơ).';

-- 2. Điền dữ liệu cho đơn cũ.
-- 2a. Đơn tạo bằng phiên bản cũ của trang đặt lịch: địa chỉ nằm ở dòng
--     "Địa chỉ chăm sóc: ..." trong ghi_chu_yeu_cau.
UPDATE public.don_dat_lich AS d
SET dia_chi_cham_soc = LEFT(
        NULLIF(BTRIM(substring(d.ghi_chu_yeu_cau FROM ('Địa chỉ chăm sóc:[[:space:]]*([^' || chr(10) || ']+)'))), ''),
        255
    )
WHERE d.dia_chi_cham_soc IS NULL
  AND d.ghi_chu_yeu_cau LIKE '%Địa chỉ chăm sóc:%';

-- 2b. Còn lại: lấy địa chỉ hiện tại trong hồ sơ phụ huynh (gần đúng nhất có thể).
UPDATE public.don_dat_lich AS d
SET dia_chi_cham_soc = LEFT(BTRIM(ph.dia_chi_chi_tiet), 255)
FROM public.phu_huynh AS ph
WHERE d.phu_huynh_id = ph.id
  AND d.dia_chi_cham_soc IS NULL
  AND NULLIF(BTRIM(ph.dia_chi_chi_tiet), '') IS NOT NULL;

-- 3. Không cho lưu địa chỉ rỗng / toàn khoảng trắng.
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'don_dat_lich_dia_chi_cham_soc_check'
          AND conrelid = 'public.don_dat_lich'::regclass
    ) THEN
        ALTER TABLE public.don_dat_lich
            ADD CONSTRAINT don_dat_lich_dia_chi_cham_soc_check
            CHECK (dia_chi_cham_soc IS NULL OR BTRIM(dia_chi_cham_soc) <> '');
    END IF;
END $$;

COMMIT;

-- Kiểm tra sau khi chạy:
--   SELECT COUNT(*) FILTER (WHERE dia_chi_cham_soc IS NULL) AS chua_co_dia_chi,
--          COUNT(*) AS tong_don
--   FROM public.don_dat_lich;

-- Hoàn tác (chỉ khi cần, sẽ mất địa chỉ đã lưu theo đơn):
--   ALTER TABLE public.don_dat_lich DROP CONSTRAINT IF EXISTS don_dat_lich_dia_chi_cham_soc_check;
--   ALTER TABLE public.don_dat_lich DROP COLUMN IF EXISTS dia_chi_cham_soc;
