# CẤU TRÚC CƠ SỞ DỮ LIỆU

- Database schema: `public`
- Tổng số bảng: 22
- Thời gian xuất: 04/11/2026 16:54:08
- Nguồn: Supabase PostgreSQL

---

## `bang_cap_xac_thuc`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.ky_nang_nguoi_giu_tre, FK → public.nguoi_giu_tre | — |
| `ky_nang_nguoi_giu_tre_id` | `bigint` | Không | — | FK → public.ky_nang_nguoi_giu_tre | — |
| `loai_giay_to` | `character varying(30)` | Có | — | — | — |
| `ten_giay_to` | `character varying(255)` | Có | — | — | — |
| `duong_dan_storage` | `text` | Có | — | — | — |
| `trang_thai_duyet` | `character varying(20)` | Có | `'PENDING'::character varying` | — | — |
| `admin_duyet_id` | `bigint` | Không | — | FK → public.users | — |
| `ly_do_tu_choi` | `text` | Không | — | — | — |
| `thoi_diem_duyet` | `timestamp with time zone` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `bang_cap_xac_thuc_loai_giay_to_check`: `CHECK (((loai_giay_to)::text = ANY ((ARRAY['CCCD_MAT_TRUOC'::character varying, 'CCCD_MAT_SAU'::character varying, 'BANG_CAP'::character varying, 'CHUNG_CHI'::character varying, 'LY_LICH'::character varying, 'KHAC'::character varying])::text[])))`
- `bang_cap_xac_thuc_trang_thai_duyet_check`: `CHECK (((trang_thai_duyet)::text = ANY ((ARRAY['PENDING'::character varying, 'APPROVED'::character varying, 'REJECTED'::character varying])::text[])))`
- `bang_cap_xac_thuc_admin_duyet_id_fkey`: `FOREIGN KEY (admin_duyet_id) REFERENCES users(id) ON DELETE SET NULL`
- `bang_cap_xac_thuc_ky_nang_nguoi_giu_tre_id_nguoi_giu_tre_i_fkey`: `FOREIGN KEY (ky_nang_nguoi_giu_tre_id, nguoi_giu_tre_id) REFERENCES ky_nang_nguoi_giu_tre(id, nguoi_giu_tre_id) ON DELETE RESTRICT`
- `bang_cap_xac_thuc_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `bang_cap_xac_thuc_pkey`: `PRIMARY KEY (id)`

### Indexes
- `bang_cap_xac_thuc_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX bang_cap_xac_thuc_pkey ON public.bang_cap_xac_thuc USING btree (id)\n  ```
- `idx_kyc_caregiver_status`\n\n  ```sql\n  CREATE INDEX idx_kyc_caregiver_status ON public.bang_cap_xac_thuc USING btree (nguoi_giu_tre_id, trang_thai_duyet)\n  ```

### RLS Policies
- Không có

## `bang_gia_dich_vu`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK, UNIQUE | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.nguoi_giu_tre, UNIQUE | — |
| `danh_muc_ky_nang_id` | `bigint` | Không | — | FK → public.danh_muc_ky_nang | — |
| `ten_goi_dich_vu` | `character varying(180)` | Có | — | — | — |
| `loai_dich_vu` | `character varying(20)` | Có | — | — | — |
| `mo_ta` | `text` | Không | — | — | — |
| `don_vi_tinh` | `character varying(20)` | Có | — | — | — |
| `don_gia` | `numeric(14,0)` | Có | — | — | — |
| `dang_hoat_dong` | `boolean` | Có | `true` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `bang_gia_dich_vu_don_gia_check`: `CHECK ((don_gia > (0)::numeric))`
- `bang_gia_dich_vu_don_vi_tinh_check`: `CHECK (((don_vi_tinh)::text = ANY ((ARRAY['THEO_GIO'::character varying, 'THEO_NGAY'::character varying, 'THEO_BUOI'::character varying])::text[])))`
- `bang_gia_dich_vu_loai_dich_vu_check`: `CHECK (((loai_dich_vu)::text = ANY ((ARRAY['CHAM_SOC'::character varying, 'GIA_SU'::character varying, 'KY_NANG'::character varying, 'KET_HOP'::character varying])::text[])))`
- `bang_gia_dich_vu_danh_muc_ky_nang_id_fkey`: `FOREIGN KEY (danh_muc_ky_nang_id) REFERENCES danh_muc_ky_nang(id) ON DELETE RESTRICT`
- `bang_gia_dich_vu_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `bang_gia_dich_vu_pkey`: `PRIMARY KEY (id)`
- `bang_gia_dich_vu_id_nguoi_giu_tre_id_key`: `UNIQUE (id, nguoi_giu_tre_id)`

### Indexes
- `bang_gia_dich_vu_id_nguoi_giu_tre_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX bang_gia_dich_vu_id_nguoi_giu_tre_id_key ON public.bang_gia_dich_vu USING btree (id, nguoi_giu_tre_id)\n  ```
- `bang_gia_dich_vu_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX bang_gia_dich_vu_pkey ON public.bang_gia_dich_vu USING btree (id)\n  ```
- `idx_bang_gia_caregiver_active`\n\n  ```sql\n  CREATE INDEX idx_bang_gia_caregiver_active ON public.bang_gia_dich_vu USING btree (nguoi_giu_tre_id, dang_hoat_dong, don_vi_tinh, don_gia)\n  ```
- `idx_bang_gia_skill`\n\n  ```sql\n  CREATE INDEX idx_bang_gia_skill ON public.bang_gia_dich_vu USING btree (danh_muc_ky_nang_id)\n  ```

### RLS Policies
- Không có

## `cuoc_tro_chuyen`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `phu_huynh_id` | `bigint` | Có | — | FK → public.phu_huynh, UNIQUE | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.nguoi_giu_tre, UNIQUE | — |
| `don_dat_lich_id` | `bigint` | Không | — | FK → public.don_dat_lich | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `cuoc_tro_chuyen_don_dat_lich_id_fkey`: `FOREIGN KEY (don_dat_lich_id) REFERENCES don_dat_lich(id) ON DELETE SET NULL`
- `cuoc_tro_chuyen_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `cuoc_tro_chuyen_phu_huynh_id_fkey`: `FOREIGN KEY (phu_huynh_id) REFERENCES phu_huynh(id) ON DELETE RESTRICT`
- `cuoc_tro_chuyen_pkey`: `PRIMARY KEY (id)`
- `cuoc_tro_chuyen_phu_huynh_id_nguoi_giu_tre_id_key`: `UNIQUE (phu_huynh_id, nguoi_giu_tre_id)`

### Indexes
- `cuoc_tro_chuyen_phu_huynh_id_nguoi_giu_tre_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX cuoc_tro_chuyen_phu_huynh_id_nguoi_giu_tre_id_key ON public.cuoc_tro_chuyen USING btree (phu_huynh_id, nguoi_giu_tre_id)\n  ```
- `cuoc_tro_chuyen_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX cuoc_tro_chuyen_pkey ON public.cuoc_tro_chuyen USING btree (id)\n  ```

### RLS Policies
- `conversation_participant_select` — Command: `SELECT`; Roles: `authenticated`; USING: `la_ben_cua_cuoc_tro_chuyen(id)`; WITH CHECK: `—`

## `danh_gia_phan_hoi`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `don_dat_lich_id` | `bigint` | Có | — | FK → public.don_dat_lich, UNIQUE | — |
| `nguoi_danh_gia_id` | `bigint` | Có | — | FK → public.nguoi_dung, UNIQUE | — |
| `nguoi_duoc_danh_gia_id` | `bigint` | Có | — | FK → public.nguoi_dung | — |
| `diem_tong` | `smallint` | Có | — | — | — |
| `diem_an_toan` | `smallint` | Không | — | — | — |
| `diem_chuyen_mon` | `smallint` | Không | — | — | — |
| `diem_thai_do` | `smallint` | Không | — | — | — |
| `nhan_xet` | `text` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `danh_gia_phan_hoi_check`: `CHECK ((nguoi_danh_gia_id <> nguoi_duoc_danh_gia_id))`
- `danh_gia_phan_hoi_diem_an_toan_check`: `CHECK (((diem_an_toan >= 1) AND (diem_an_toan <= 5)))`
- `danh_gia_phan_hoi_diem_chuyen_mon_check`: `CHECK (((diem_chuyen_mon >= 1) AND (diem_chuyen_mon <= 5)))`
- `danh_gia_phan_hoi_diem_thai_do_check`: `CHECK (((diem_thai_do >= 1) AND (diem_thai_do <= 5)))`
- `danh_gia_phan_hoi_diem_tong_check`: `CHECK (((diem_tong >= 1) AND (diem_tong <= 5)))`
- `danh_gia_phan_hoi_don_dat_lich_id_fkey`: `FOREIGN KEY (don_dat_lich_id) REFERENCES don_dat_lich(id) ON DELETE RESTRICT`
- `danh_gia_phan_hoi_nguoi_danh_gia_id_fkey`: `FOREIGN KEY (nguoi_danh_gia_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `danh_gia_phan_hoi_nguoi_duoc_danh_gia_id_fkey`: `FOREIGN KEY (nguoi_duoc_danh_gia_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `danh_gia_phan_hoi_pkey`: `PRIMARY KEY (id)`
- `danh_gia_phan_hoi_don_dat_lich_id_nguoi_danh_gia_id_key`: `UNIQUE (don_dat_lich_id, nguoi_danh_gia_id)`

### Indexes
- `danh_gia_phan_hoi_don_dat_lich_id_nguoi_danh_gia_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX danh_gia_phan_hoi_don_dat_lich_id_nguoi_danh_gia_id_key ON public.danh_gia_phan_hoi USING btree (don_dat_lich_id, nguoi_danh_gia_id)\n  ```
- `danh_gia_phan_hoi_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX danh_gia_phan_hoi_pkey ON public.danh_gia_phan_hoi USING btree (id)\n  ```
- `idx_reviews_target_date`\n\n  ```sql\n  CREATE INDEX idx_reviews_target_date ON public.danh_gia_phan_hoi USING btree (nguoi_duoc_danh_gia_id, created_at DESC)\n  ```

### RLS Policies
- Không có

## `danh_muc_ky_nang`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `ten` | `character varying(150)` | Có | — | UNIQUE | — |
| `ma_slug` | `character varying(180)` | Không | — | UNIQUE | — |
| `nhom_ky_nang` | `character varying(30)` | Có | — | — | — |
| `mo_ta` | `text` | Không | — | — | — |
| `dang_hoat_dong` | `boolean` | Có | `true` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `danh_muc_ky_nang_nhom_ky_nang_check`: `CHECK (((nhom_ky_nang)::text = ANY ((ARRAY['CHAM_SOC'::character varying, 'HOC_VAN'::character varying, 'NGOAI_NGU'::character varying, 'THE_THAO'::character varying, 'NANG_KHIEU'::character varying, 'KHAC'::character varying])::text[])))`
- `danh_muc_ky_nang_pkey`: `PRIMARY KEY (id)`
- `danh_muc_ky_nang_ma_slug_key`: `UNIQUE (ma_slug)`
- `danh_muc_ky_nang_ten_key`: `UNIQUE (ten)`

### Indexes
- `danh_muc_ky_nang_ma_slug_key`\n\n  ```sql\n  CREATE UNIQUE INDEX danh_muc_ky_nang_ma_slug_key ON public.danh_muc_ky_nang USING btree (ma_slug)\n  ```
- `danh_muc_ky_nang_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX danh_muc_ky_nang_pkey ON public.danh_muc_ky_nang USING btree (id)\n  ```
- `danh_muc_ky_nang_ten_key`\n\n  ```sql\n  CREATE UNIQUE INDEX danh_muc_ky_nang_ten_key ON public.danh_muc_ky_nang USING btree (ten)\n  ```

### RLS Policies
- Không có

## `don_dat_lich`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `phu_huynh_id` | `bigint` | Có | — | FK → public.phu_huynh, FK → public.tre_nho | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.bang_gia_dich_vu, FK → public.nguoi_giu_tre | — |
| `tre_nho_id` | `bigint` | Có | — | FK → public.tre_nho | — |
| `bang_gia_dich_vu_id` | `bigint` | Không | — | FK → public.bang_gia_dich_vu | — |
| `trang_thai` | `character varying(32)` | Có | `'PENDING'::character varying` | — | — |
| `thoi_gian_bat_dau` | `timestamp with time zone` | Có | — | — | — |
| `thoi_gian_ket_thuc` | `timestamp with time zone` | Có | — | — | — |
| `ghi_chu_yeu_cau` | `text` | Không | — | — | — |
| `ly_do_tu_choi` | `text` | Không | — | — | — |
| `ten_goi_dich_vu_snapshot` | `character varying(180)` | Có | — | — | — |
| `loai_dich_vu_snapshot` | `character varying(20)` | Có | — | — | — |
| `don_vi_tinh_snapshot` | `character varying(20)` | Có | — | — | — |
| `don_gia_snapshot` | `numeric(14,0)` | Có | — | — | — |
| `so_luong_tinh_tien` | `numeric(8,2)` | Có | — | — | — |
| `tong_tien` | `numeric(14,0)` | Có | — | — | — |
| `ty_le_coc` | `numeric(5,2)` | Có | `25.00` | — | — |
| `tien_coc` | `numeric(14,0)` | Có | — | — | — |
| `han_thanh_toan_coc` | `timestamp with time zone` | Không | — | — | — |
| `thoi_diem_bat_dau_thuc_te` | `timestamp with time zone` | Không | — | — | — |
| `thoi_diem_ket_thuc_thuc_te` | `timestamp with time zone` | Không | — | — | — |
| `phu_huynh_xac_nhan_hoan_tat` | `boolean` | Có | `false` | — | — |
| `thoi_diem_xac_nhan_hoan_tat` | `timestamp with time zone` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `don_dat_lich_check`: `CHECK ((thoi_gian_bat_dau < thoi_gian_ket_thuc))`
- `don_dat_lich_check1`: `CHECK (((thoi_diem_ket_thuc_thuc_te IS NULL) OR (thoi_diem_bat_dau_thuc_te IS NULL) OR (thoi_diem_bat_dau_thuc_te <= thoi_diem_ket_thuc_thuc_te)))`
- `don_dat_lich_don_gia_snapshot_check`: `CHECK ((don_gia_snapshot > (0)::numeric))`
- `don_dat_lich_don_vi_tinh_snapshot_check`: `CHECK (((don_vi_tinh_snapshot)::text = ANY ((ARRAY['THEO_GIO'::character varying, 'THEO_NGAY'::character varying, 'THEO_BUOI'::character varying])::text[])))`
- `don_dat_lich_loai_dich_vu_snapshot_check`: `CHECK (((loai_dich_vu_snapshot)::text = ANY ((ARRAY['CHAM_SOC'::character varying, 'GIA_SU'::character varying, 'KY_NANG'::character varying, 'KET_HOP'::character varying])::text[])))`
- `don_dat_lich_so_luong_tinh_tien_check`: `CHECK ((so_luong_tinh_tien > (0)::numeric))`
- `don_dat_lich_tien_coc_check`: `CHECK ((tien_coc >= (0)::numeric))`
- `don_dat_lich_tong_tien_check`: `CHECK ((tong_tien >= (0)::numeric))`
- `don_dat_lich_trang_thai_check`: `CHECK (((trang_thai)::text = ANY ((ARRAY['PENDING'::character varying, 'ACCEPTED'::character varying, 'CONFIRMED'::character varying, 'REJECTED'::character varying, 'IN_PROGRESS'::character varying, 'WAITING_PARENT_CONFIRMATION'::character varying, 'COMPLETED'::character varying, 'CANCELLED'::character varying])::text[])))`
- `don_dat_lich_ty_le_coc_check`: `CHECK (((ty_le_coc >= (20)::numeric) AND (ty_le_coc <= (30)::numeric)))`
- `don_dat_lich_bang_gia_dich_vu_id_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (bang_gia_dich_vu_id, nguoi_giu_tre_id) REFERENCES bang_gia_dich_vu(id, nguoi_giu_tre_id) ON DELETE RESTRICT`
- `don_dat_lich_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `don_dat_lich_phu_huynh_id_fkey`: `FOREIGN KEY (phu_huynh_id) REFERENCES phu_huynh(id) ON DELETE RESTRICT`
- `don_dat_lich_tre_nho_id_phu_huynh_id_fkey`: `FOREIGN KEY (tre_nho_id, phu_huynh_id) REFERENCES tre_nho(id, phu_huynh_id) ON DELETE RESTRICT`
- `don_dat_lich_pkey`: `PRIMARY KEY (id)`
- `don_dat_lich_khong_trung_lich`: `EXCLUDE USING gist (nguoi_giu_tre_id WITH =, tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)'::text) WITH &&) WHERE (((trang_thai)::text = ANY ((ARRAY['ACCEPTED'::character varying, 'CONFIRMED'::character varying, 'IN_PROGRESS'::character varying, 'WAITING_PARENT_CONFIRMATION'::character varying])::text[])))`

### Indexes
- `don_dat_lich_khong_trung_lich`\n\n  ```sql\n  CREATE INDEX don_dat_lich_khong_trung_lich ON public.don_dat_lich USING gist (nguoi_giu_tre_id, tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)'::text)) WHERE ((trang_thai)::text = ANY ((ARRAY['ACCEPTED'::character varying, 'CONFIRMED'::character varying, 'IN_PROGRESS'::character varying, 'WAITING_PARENT_CONFIRMATION'::character varying])::text[]))\n  ```
- `don_dat_lich_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX don_dat_lich_pkey ON public.don_dat_lich USING btree (id)\n  ```
- `idx_booking_caregiver_status_date`\n\n  ```sql\n  CREATE INDEX idx_booking_caregiver_status_date ON public.don_dat_lich USING btree (nguoi_giu_tre_id, trang_thai, thoi_gian_bat_dau)\n  ```
- `idx_booking_parent_date`\n\n  ```sql\n  CREATE INDEX idx_booking_parent_date ON public.don_dat_lich USING btree (phu_huynh_id, thoi_gian_bat_dau DESC)\n  ```
- `idx_booking_status_date`\n\n  ```sql\n  CREATE INDEX idx_booking_status_date ON public.don_dat_lich USING btree (trang_thai, thoi_gian_bat_dau)\n  ```

### RLS Policies
- `booking_participant_select` — Command: `SELECT`; Roles: `authenticated`; USING: `la_ben_cua_don(id)`; WITH CHECK: `—`

## `giao_dich_thanh_toan`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `don_dat_lich_id` | `bigint` | Có | — | FK → public.don_dat_lich | — |
| `nguoi_thanh_toan_id` | `bigint` | Không | — | FK → public.nguoi_dung | — |
| `nguoi_nhan_id` | `bigint` | Không | — | FK → public.nguoi_dung | — |
| `loai_giao_dich` | `character varying(20)` | Có | — | — | — |
| `nha_cung_cap` | `character varying(40)` | Có | `'QR_WEBHOOK'::character varying` | — | — |
| `ma_giao_dich_noi_bo` | `character varying(100)` | Có | — | UNIQUE | — |
| `ma_doi_soat_ngan_hang` | `character varying(150)` | Không | — | UNIQUE | — |
| `so_tien` | `numeric(14,0)` | Có | — | — | — |
| `don_vi_tien` | `character varying(3)` | Có | `'VND'::character varying` | — | — |
| `trang_thai` | `character varying(20)` | Có | `'PENDING'::character varying` | — | — |
| `du_lieu_webhook` | `jsonb` | Không | — | — | — |
| `thoi_diem_thanh_toan` | `timestamp with time zone` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `giao_dich_thanh_toan_don_vi_tien_check`: `CHECK (((don_vi_tien)::text = 'VND'::text))`
- `giao_dich_thanh_toan_loai_giao_dich_check`: `CHECK (((loai_giao_dich)::text = ANY ((ARRAY['DAT_COC'::character varying, 'THANH_TOAN_CON_LAI'::character varying, 'HOAN_TIEN'::character varying, 'GIAI_NGAN'::character varying, 'PHI_NEN_TANG'::character varying])::text[])))`
- `giao_dich_thanh_toan_so_tien_check`: `CHECK ((so_tien > (0)::numeric))`
- `giao_dich_thanh_toan_trang_thai_check`: `CHECK (((trang_thai)::text = ANY ((ARRAY['PENDING'::character varying, 'SUCCEEDED'::character varying, 'FAILED'::character varying, 'REFUNDED'::character varying, 'CANCELLED'::character varying])::text[])))`
- `giao_dich_thanh_toan_don_dat_lich_id_fkey`: `FOREIGN KEY (don_dat_lich_id) REFERENCES don_dat_lich(id) ON DELETE RESTRICT`
- `giao_dich_thanh_toan_nguoi_nhan_id_fkey`: `FOREIGN KEY (nguoi_nhan_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `giao_dich_thanh_toan_nguoi_thanh_toan_id_fkey`: `FOREIGN KEY (nguoi_thanh_toan_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `giao_dich_thanh_toan_pkey`: `PRIMARY KEY (id)`
- `giao_dich_thanh_toan_ma_doi_soat_ngan_hang_key`: `UNIQUE (ma_doi_soat_ngan_hang)`
- `giao_dich_thanh_toan_ma_giao_dich_noi_bo_key`: `UNIQUE (ma_giao_dich_noi_bo)`

### Indexes
- `giao_dich_thanh_toan_ma_doi_soat_ngan_hang_key`\n\n  ```sql\n  CREATE UNIQUE INDEX giao_dich_thanh_toan_ma_doi_soat_ngan_hang_key ON public.giao_dich_thanh_toan USING btree (ma_doi_soat_ngan_hang)\n  ```
- `giao_dich_thanh_toan_ma_giao_dich_noi_bo_key`\n\n  ```sql\n  CREATE UNIQUE INDEX giao_dich_thanh_toan_ma_giao_dich_noi_bo_key ON public.giao_dich_thanh_toan USING btree (ma_giao_dich_noi_bo)\n  ```
- `giao_dich_thanh_toan_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX giao_dich_thanh_toan_pkey ON public.giao_dich_thanh_toan USING btree (id)\n  ```
- `idx_payment_booking_status`\n\n  ```sql\n  CREATE INDEX idx_payment_booking_status ON public.giao_dich_thanh_toan USING btree (don_dat_lich_id, trang_thai)\n  ```
- `idx_payment_created`\n\n  ```sql\n  CREATE INDEX idx_payment_created ON public.giao_dich_thanh_toan USING btree (created_at DESC)\n  ```

### RLS Policies
- Không có

## `ky_nang_nguoi_giu_tre`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK, UNIQUE | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.nguoi_giu_tre, UNIQUE, UNIQUE | — |
| `danh_muc_ky_nang_id` | `bigint` | Có | — | FK → public.danh_muc_ky_nang, UNIQUE | — |
| `muc_do` | `character varying(20)` | Không | — | — | — |
| `kinh_nghiem_nam` | `smallint` | Có | `0` | — | — |
| `mo_ta_kinh_nghiem` | `text` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `ky_nang_nguoi_giu_tre_kinh_nghiem_nam_check`: `CHECK ((kinh_nghiem_nam >= 0))`
- `ky_nang_nguoi_giu_tre_muc_do_check`: `CHECK (((muc_do)::text = ANY ((ARRAY['CO_BAN'::character varying, 'TRUNG_CAP'::character varying, 'NANG_CAO'::character varying, 'CHUYEN_NGHIEP'::character varying])::text[])))`
- `ky_nang_nguoi_giu_tre_danh_muc_ky_nang_id_fkey`: `FOREIGN KEY (danh_muc_ky_nang_id) REFERENCES danh_muc_ky_nang(id) ON DELETE RESTRICT`
- `ky_nang_nguoi_giu_tre_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `ky_nang_nguoi_giu_tre_pkey`: `PRIMARY KEY (id)`
- `ky_nang_nguoi_giu_tre_id_nguoi_giu_tre_id_key`: `UNIQUE (id, nguoi_giu_tre_id)`
- `ky_nang_nguoi_giu_tre_nguoi_giu_tre_id_danh_muc_ky_nang_id_key`: `UNIQUE (nguoi_giu_tre_id, danh_muc_ky_nang_id)`

### Indexes
- `idx_ky_nang_skill_caregiver`\n\n  ```sql\n  CREATE INDEX idx_ky_nang_skill_caregiver ON public.ky_nang_nguoi_giu_tre USING btree (danh_muc_ky_nang_id, nguoi_giu_tre_id)\n  ```
- `ky_nang_nguoi_giu_tre_id_nguoi_giu_tre_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX ky_nang_nguoi_giu_tre_id_nguoi_giu_tre_id_key ON public.ky_nang_nguoi_giu_tre USING btree (id, nguoi_giu_tre_id)\n  ```
- `ky_nang_nguoi_giu_tre_nguoi_giu_tre_id_danh_muc_ky_nang_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX ky_nang_nguoi_giu_tre_nguoi_giu_tre_id_danh_muc_ky_nang_id_key ON public.ky_nang_nguoi_giu_tre USING btree (nguoi_giu_tre_id, danh_muc_ky_nang_id)\n  ```
- `ky_nang_nguoi_giu_tre_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX ky_nang_nguoi_giu_tre_pkey ON public.ky_nang_nguoi_giu_tre USING btree (id)\n  ```

### RLS Policies
- Không có

## `lich_nghi_dot_xuat`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.nguoi_giu_tre | — |
| `thoi_gian_bat_dau` | `timestamp with time zone` | Có | — | — | — |
| `thoi_gian_ket_thuc` | `timestamp with time zone` | Có | — | — | — |
| `ly_do` | `text` | Không | — | — | — |
| `ca_ngay` | `boolean` | Có | `false` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `lich_nghi_dot_xuat_check`: `CHECK ((thoi_gian_bat_dau < thoi_gian_ket_thuc))`
- `lich_nghi_dot_xuat_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `lich_nghi_dot_xuat_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_lich_nghi_caregiver_time`\n\n  ```sql\n  CREATE INDEX idx_lich_nghi_caregiver_time ON public.lich_nghi_dot_xuat USING gist (nguoi_giu_tre_id, tstzrange(thoi_gian_bat_dau, thoi_gian_ket_thuc, '[)'::text))\n  ```
- `lich_nghi_dot_xuat_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX lich_nghi_dot_xuat_pkey ON public.lich_nghi_dot_xuat USING btree (id)\n  ```

### RLS Policies
- Không có

## `lich_ranh_hang_tuan`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nguoi_giu_tre_id` | `bigint` | Có | — | FK → public.nguoi_giu_tre | — |
| `thu_trong_tuan` | `smallint` | Có | — | — | — |
| `gio_bat_dau` | `time without time zone` | Có | — | — | — |
| `gio_ket_thuc` | `time without time zone` | Có | — | — | — |
| `ngay_hieu_luc_tu` | `date` | Không | — | — | — |
| `ngay_hieu_luc_den` | `date` | Không | — | — | — |
| `dang_hoat_dong` | `boolean` | Có | `true` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `lich_ranh_hang_tuan_check`: `CHECK ((gio_bat_dau < gio_ket_thuc))`
- `lich_ranh_hang_tuan_check1`: `CHECK (((ngay_hieu_luc_den IS NULL) OR (ngay_hieu_luc_tu IS NULL) OR (ngay_hieu_luc_den >= ngay_hieu_luc_tu)))`
- `lich_ranh_hang_tuan_thu_trong_tuan_check`: `CHECK (((thu_trong_tuan >= 1) AND (thu_trong_tuan <= 7)))`
- `lich_ranh_hang_tuan_nguoi_giu_tre_id_fkey`: `FOREIGN KEY (nguoi_giu_tre_id) REFERENCES nguoi_giu_tre(id) ON DELETE RESTRICT`
- `lich_ranh_hang_tuan_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_lich_ranh_weekday`\n\n  ```sql\n  CREATE INDEX idx_lich_ranh_weekday ON public.lich_ranh_hang_tuan USING btree (nguoi_giu_tre_id, thu_trong_tuan, dang_hoat_dong)\n  ```
- `lich_ranh_hang_tuan_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX lich_ranh_hang_tuan_pkey ON public.lich_ranh_hang_tuan USING btree (id)\n  ```

### RLS Policies
- Không có

## `lich_su_trang_thai_don`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `don_dat_lich_id` | `bigint` | Có | — | FK → public.don_dat_lich | — |
| `trang_thai_cu` | `character varying(32)` | Không | — | — | — |
| `trang_thai_moi` | `character varying(32)` | Có | — | — | — |
| `loai_tac_nhan` | `character varying(10)` | Có | — | — | — |
| `nguoi_dung_id` | `bigint` | Không | — | FK → public.nguoi_dung | — |
| `admin_id` | `bigint` | Không | — | FK → public.users | — |
| `ly_do` | `text` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `lich_su_trang_thai_don_check`: `CHECK (((((loai_tac_nhan)::text = 'USER'::text) AND (nguoi_dung_id IS NOT NULL) AND (admin_id IS NULL)) OR (((loai_tac_nhan)::text = 'ADMIN'::text) AND (admin_id IS NOT NULL) AND (nguoi_dung_id IS NULL)) OR (((loai_tac_nhan)::text = 'SYSTEM'::text) AND (nguoi_dung_id IS NULL) AND (admin_id IS NULL))))`
- `lich_su_trang_thai_don_loai_tac_nhan_check`: `CHECK (((loai_tac_nhan)::text = ANY ((ARRAY['USER'::character varying, 'ADMIN'::character varying, 'SYSTEM'::character varying])::text[])))`
- `lich_su_trang_thai_don_admin_id_fkey`: `FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL`
- `lich_su_trang_thai_don_don_dat_lich_id_fkey`: `FOREIGN KEY (don_dat_lich_id) REFERENCES don_dat_lich(id) ON DELETE RESTRICT`
- `lich_su_trang_thai_don_nguoi_dung_id_fkey`: `FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL`
- `lich_su_trang_thai_don_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_booking_history_booking_time`\n\n  ```sql\n  CREATE INDEX idx_booking_history_booking_time ON public.lich_su_trang_thai_don USING btree (don_dat_lich_id, created_at)\n  ```
- `lich_su_trang_thai_don_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX lich_su_trang_thai_don_pkey ON public.lich_su_trang_thai_don USING btree (id)\n  ```

### RLS Policies
- Không có

## `nguoi_dung`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `auth_id` | `uuid` | Có | — | FK → auth.users, UNIQUE | — |
| `ho_ten` | `character varying(255)` | Có | — | — | — |
| `email` | `character varying(255)` | Có | — | UNIQUE | — |
| `so_dien_thoai` | `character varying(20)` | Không | — | UNIQUE | — |
| `vai_tro` | `character varying(20)` | Có | — | — | — |
| `trang_thai` | `character varying(20)` | Có | `'ACTIVE'::character varying` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `nguoi_dung_trang_thai_check`: `CHECK (((trang_thai)::text = ANY ((ARRAY['ACTIVE'::character varying, 'SUSPENDED'::character varying, 'INACTIVE'::character varying])::text[])))`
- `nguoi_dung_vai_tro_check`: `CHECK (((vai_tro)::text = ANY ((ARRAY['PHU_HUYNH'::character varying, 'NGUOI_GIU_TRE'::character varying])::text[])))`
- `nguoi_dung_auth_id_fkey`: `FOREIGN KEY (auth_id) REFERENCES auth.users(id) ON DELETE RESTRICT`
- `nguoi_dung_pkey`: `PRIMARY KEY (id)`
- `nguoi_dung_auth_id_key`: `UNIQUE (auth_id)`
- `nguoi_dung_email_key`: `UNIQUE (email)`
- `nguoi_dung_so_dien_thoai_key`: `UNIQUE (so_dien_thoai)`

### Indexes
- `idx_nguoi_dung_vai_tro_trang_thai`\n\n  ```sql\n  CREATE INDEX idx_nguoi_dung_vai_tro_trang_thai ON public.nguoi_dung USING btree (vai_tro, trang_thai)\n  ```
- `nguoi_dung_auth_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX nguoi_dung_auth_id_key ON public.nguoi_dung USING btree (auth_id)\n  ```
- `nguoi_dung_email_key`\n\n  ```sql\n  CREATE UNIQUE INDEX nguoi_dung_email_key ON public.nguoi_dung USING btree (email)\n  ```
- `nguoi_dung_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX nguoi_dung_pkey ON public.nguoi_dung USING btree (id)\n  ```
- `nguoi_dung_so_dien_thoai_key`\n\n  ```sql\n  CREATE UNIQUE INDEX nguoi_dung_so_dien_thoai_key ON public.nguoi_dung USING btree (so_dien_thoai)\n  ```

### RLS Policies
- Không có

## `nguoi_giu_tre`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nguoi_dung_id` | `bigint` | Có | — | FK → public.nguoi_dung, UNIQUE | — |
| `tinh_thanh_id` | `bigint` | Không | — | FK → public.phuong_xa, FK → public.tinh_thanh | — |
| `phuong_xa_id` | `bigint` | Không | — | FK → public.phuong_xa | — |
| `gioi_thieu` | `text` | Không | — | — | — |
| `kinh_nghiem_nam` | `smallint` | Có | `0` | — | — |
| `dia_chi_lam_viec` | `text` | Không | — | — | — |
| `trang_thai_kyc` | `character varying(20)` | Có | `'NOT_SUBMITTED'::character varying` | — | — |
| `diem_danh_gia_tb` | `numeric(3,2)` | Có | `0` | — | — |
| `so_luot_danh_gia` | `integer` | Có | `0` | — | — |
| `anh_dai_dien` | `text` | Không | — | — | — |
| `ten_ngan_hang` | `character varying(100)` | Không | — | — | — |
| `chu_tai_khoan` | `character varying(150)` | Không | — | — | — |
| `so_tai_khoan_ma_hoa` | `text` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `nguoi_giu_tre_check`: `CHECK (((phuong_xa_id IS NULL) OR (tinh_thanh_id IS NOT NULL)))`
- `nguoi_giu_tre_diem_danh_gia_tb_check`: `CHECK (((diem_danh_gia_tb >= (0)::numeric) AND (diem_danh_gia_tb <= (5)::numeric)))`
- `nguoi_giu_tre_kinh_nghiem_nam_check`: `CHECK ((kinh_nghiem_nam >= 0))`
- `nguoi_giu_tre_so_luot_danh_gia_check`: `CHECK ((so_luot_danh_gia >= 0))`
- `nguoi_giu_tre_trang_thai_kyc_check`: `CHECK (((trang_thai_kyc)::text = ANY ((ARRAY['NOT_SUBMITTED'::character varying, 'PENDING'::character varying, 'VERIFIED'::character varying, 'REJECTED'::character varying])::text[])))`
- `nguoi_giu_tre_nguoi_dung_id_fkey`: `FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `nguoi_giu_tre_phuong_xa_id_tinh_thanh_id_fkey`: `FOREIGN KEY (phuong_xa_id, tinh_thanh_id) REFERENCES phuong_xa(id, tinh_thanh_id) ON DELETE RESTRICT`
- `nguoi_giu_tre_tinh_thanh_id_fkey`: `FOREIGN KEY (tinh_thanh_id) REFERENCES tinh_thanh(id) ON DELETE SET NULL`
- `nguoi_giu_tre_pkey`: `PRIMARY KEY (id)`
- `nguoi_giu_tre_nguoi_dung_id_key`: `UNIQUE (nguoi_dung_id)`

### Indexes
- `idx_nguoi_giu_tre_search`\n\n  ```sql\n  CREATE INDEX idx_nguoi_giu_tre_search ON public.nguoi_giu_tre USING btree (trang_thai_kyc, tinh_thanh_id, phuong_xa_id, diem_danh_gia_tb DESC)\n  ```
- `nguoi_giu_tre_nguoi_dung_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX nguoi_giu_tre_nguoi_dung_id_key ON public.nguoi_giu_tre USING btree (nguoi_dung_id)\n  ```
- `nguoi_giu_tre_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX nguoi_giu_tre_pkey ON public.nguoi_giu_tre USING btree (id)\n  ```

### RLS Policies
- Không có

## `nhat_ky_ca_lam`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `don_dat_lich_id` | `bigint` | Có | — | FK → public.don_dat_lich | — |
| `nguoi_dung_id` | `bigint` | Có | — | FK → public.nguoi_dung | — |
| `loai_nhat_ky` | `character varying(20)` | Có | `'CAP_NHAT'::character varying` | — | — |
| `noi_dung` | `text` | Có | — | — | — |
| `thoi_diem` | `timestamp with time zone` | Có | `now()` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `nhat_ky_ca_lam_loai_nhat_ky_check`: `CHECK (((loai_nhat_ky)::text = ANY ((ARRAY['BAT_DAU_CA'::character varying, 'CAP_NHAT'::character varying, 'AN_UONG'::character varying, 'HOC_TAP'::character varying, 'SUC_KHOE'::character varying, 'KET_THUC_CA'::character varying, 'KHAC'::character varying])::text[])))`
- `nhat_ky_ca_lam_don_dat_lich_id_fkey`: `FOREIGN KEY (don_dat_lich_id) REFERENCES don_dat_lich(id) ON DELETE RESTRICT`
- `nhat_ky_ca_lam_nguoi_dung_id_fkey`: `FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `nhat_ky_ca_lam_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_daily_log_booking_time`\n\n  ```sql\n  CREATE INDEX idx_daily_log_booking_time ON public.nhat_ky_ca_lam USING btree (don_dat_lich_id, thoi_diem DESC)\n  ```
- `nhat_ky_ca_lam_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX nhat_ky_ca_lam_pkey ON public.nhat_ky_ca_lam USING btree (id)\n  ```

### RLS Policies
- `care_log_participant_select` — Command: `SELECT`; Roles: `authenticated`; USING: `la_ben_cua_don(don_dat_lich_id)`; WITH CHECK: `—`

## `nhat_ky_tep`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nhat_ky_ca_lam_id` | `bigint` | Có | — | FK → public.nhat_ky_ca_lam | — |
| `ten_tep_goc` | `character varying(255)` | Có | — | — | — |
| `duong_dan_storage` | `text` | Có | — | — | — |
| `loai_tep` | `character varying(10)` | Có | — | — | — |
| `mime_type` | `character varying(120)` | Có | — | — | — |
| `dung_luong_byte` | `bigint` | Có | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `nhat_ky_tep_dung_luong_byte_check`: `CHECK ((dung_luong_byte > 0))`
- `nhat_ky_tep_loai_tep_check`: `CHECK (((loai_tep)::text = ANY ((ARRAY['IMAGE'::character varying, 'VIDEO'::character varying, 'FILE'::character varying])::text[])))`
- `nhat_ky_tep_nhat_ky_ca_lam_id_fkey`: `FOREIGN KEY (nhat_ky_ca_lam_id) REFERENCES nhat_ky_ca_lam(id) ON DELETE RESTRICT`
- `nhat_ky_tep_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_nhat_ky_tep_log`\n\n  ```sql\n  CREATE INDEX idx_nhat_ky_tep_log ON public.nhat_ky_tep USING btree (nhat_ky_ca_lam_id)\n  ```
- `nhat_ky_tep_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX nhat_ky_tep_pkey ON public.nhat_ky_tep USING btree (id)\n  ```

### RLS Policies
- `care_file_participant_select` — Command: `SELECT`; Roles: `authenticated`; USING: `(EXISTS ( SELECT 1
   FROM nhat_ky_ca_lam l
  WHERE ((l.id = nhat_ky_tep.nhat_ky_ca_lam_id) AND la_ben_cua_don(l.don_dat_lich_id))))`; WITH CHECK: `—`

## `phu_huynh`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nguoi_dung_id` | `bigint` | Có | — | FK → public.nguoi_dung, UNIQUE | — |
| `tinh_thanh_id` | `bigint` | Không | — | FK → public.phuong_xa, FK → public.tinh_thanh | — |
| `phuong_xa_id` | `bigint` | Không | — | FK → public.phuong_xa | — |
| `dia_chi_chi_tiet` | `character varying(255)` | Không | — | — | — |
| `anh_dai_dien` | `text` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `phu_huynh_check`: `CHECK (((phuong_xa_id IS NULL) OR (tinh_thanh_id IS NOT NULL)))`
- `phu_huynh_nguoi_dung_id_fkey`: `FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `phu_huynh_phuong_xa_id_tinh_thanh_id_fkey`: `FOREIGN KEY (phuong_xa_id, tinh_thanh_id) REFERENCES phuong_xa(id, tinh_thanh_id) ON DELETE RESTRICT`
- `phu_huynh_tinh_thanh_id_fkey`: `FOREIGN KEY (tinh_thanh_id) REFERENCES tinh_thanh(id) ON DELETE SET NULL`
- `phu_huynh_pkey`: `PRIMARY KEY (id)`
- `phu_huynh_nguoi_dung_id_key`: `UNIQUE (nguoi_dung_id)`

### Indexes
- `idx_phu_huynh_khu_vuc`\n\n  ```sql\n  CREATE INDEX idx_phu_huynh_khu_vuc ON public.phu_huynh USING btree (tinh_thanh_id, phuong_xa_id)\n  ```
- `phu_huynh_nguoi_dung_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX phu_huynh_nguoi_dung_id_key ON public.phu_huynh USING btree (nguoi_dung_id)\n  ```
- `phu_huynh_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX phu_huynh_pkey ON public.phu_huynh USING btree (id)\n  ```

### RLS Policies
- Không có

## `phuong_xa`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK, UNIQUE | — |
| `tinh_thanh_id` | `bigint` | Có | — | FK → public.tinh_thanh, UNIQUE | — |
| `ma_dinh_danh` | `character varying(30)` | Không | — | UNIQUE | — |
| `ten` | `character varying(150)` | Có | — | — | — |
| `dang_hoat_dong` | `boolean` | Có | `true` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `phuong_xa_tinh_thanh_id_fkey`: `FOREIGN KEY (tinh_thanh_id) REFERENCES tinh_thanh(id) ON DELETE RESTRICT`
- `phuong_xa_pkey`: `PRIMARY KEY (id)`
- `phuong_xa_id_tinh_thanh_id_key`: `UNIQUE (id, tinh_thanh_id)`
- `phuong_xa_ma_dinh_danh_key`: `UNIQUE (ma_dinh_danh)`

### Indexes
- `idx_phuong_xa_tinh_thanh`\n\n  ```sql\n  CREATE INDEX idx_phuong_xa_tinh_thanh ON public.phuong_xa USING btree (tinh_thanh_id, dang_hoat_dong)\n  ```
- `phuong_xa_id_tinh_thanh_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX phuong_xa_id_tinh_thanh_id_key ON public.phuong_xa USING btree (id, tinh_thanh_id)\n  ```
- `phuong_xa_ma_dinh_danh_key`\n\n  ```sql\n  CREATE UNIQUE INDEX phuong_xa_ma_dinh_danh_key ON public.phuong_xa USING btree (ma_dinh_danh)\n  ```
- `phuong_xa_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX phuong_xa_pkey ON public.phuong_xa USING btree (id)\n  ```

### RLS Policies
- Không có

## `thong_bao`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `nguoi_dung_id` | `bigint` | Có | — | FK → public.nguoi_dung | — |
| `loai_thong_bao` | `character varying(40)` | Có | — | — | — |
| `tieu_de` | `character varying(180)` | Có | — | — | — |
| `noi_dung` | `text` | Có | — | — | — |
| `don_dat_lich_id` | `bigint` | Không | — | FK → public.don_dat_lich | — |
| `du_lieu` | `jsonb` | Không | — | — | — |
| `da_doc_luc` | `timestamp with time zone` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `thong_bao_don_dat_lich_id_fkey`: `FOREIGN KEY (don_dat_lich_id) REFERENCES don_dat_lich(id) ON DELETE SET NULL`
- `thong_bao_nguoi_dung_id_fkey`: `FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `thong_bao_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_notifications_user_unread`\n\n  ```sql\n  CREATE INDEX idx_notifications_user_unread ON public.thong_bao USING btree (nguoi_dung_id, da_doc_luc, created_at DESC)\n  ```
- `thong_bao_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX thong_bao_pkey ON public.thong_bao USING btree (id)\n  ```

### RLS Policies
- `notification_owner_select` — Command: `SELECT`; Roles: `authenticated`; USING: `(nguoi_dung_id = nguoi_dung_hien_tai_id())`; WITH CHECK: `—`

## `tin_nhan`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `cuoc_tro_chuyen_id` | `bigint` | Có | — | FK → public.cuoc_tro_chuyen | — |
| `nguoi_dung_id` | `bigint` | Có | — | FK → public.nguoi_dung | — |
| `loai_tin_nhan` | `character varying(10)` | Có | `'TEXT'::character varying` | — | — |
| `noi_dung` | `text` | Không | — | — | — |
| `duong_dan_storage` | `text` | Không | — | — | — |
| `da_doc_luc` | `timestamp with time zone` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `tin_nhan_check`: `CHECK (((NULLIF(btrim(noi_dung), ''::text) IS NOT NULL) OR (duong_dan_storage IS NOT NULL) OR ((loai_tin_nhan)::text = 'SYSTEM'::text)))`
- `tin_nhan_loai_tin_nhan_check`: `CHECK (((loai_tin_nhan)::text = ANY ((ARRAY['TEXT'::character varying, 'IMAGE'::character varying, 'VIDEO'::character varying, 'FILE'::character varying, 'SYSTEM'::character varying])::text[])))`
- `tin_nhan_cuoc_tro_chuyen_id_fkey`: `FOREIGN KEY (cuoc_tro_chuyen_id) REFERENCES cuoc_tro_chuyen(id) ON DELETE RESTRICT`
- `tin_nhan_nguoi_dung_id_fkey`: `FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE RESTRICT`
- `tin_nhan_pkey`: `PRIMARY KEY (id)`

### Indexes
- `idx_chat_messages_conversation_time`\n\n  ```sql\n  CREATE INDEX idx_chat_messages_conversation_time ON public.tin_nhan USING btree (cuoc_tro_chuyen_id, created_at DESC)\n  ```
- `tin_nhan_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX tin_nhan_pkey ON public.tin_nhan USING btree (id)\n  ```

### RLS Policies
- `message_participant_insert` — Command: `INSERT`; Roles: `authenticated`; USING: `—`; WITH CHECK: `((nguoi_dung_id = nguoi_dung_hien_tai_id()) AND la_ben_cua_cuoc_tro_chuyen(cuoc_tro_chuyen_id))`
- `message_participant_select` — Command: `SELECT`; Roles: `authenticated`; USING: `la_ben_cua_cuoc_tro_chuyen(cuoc_tro_chuyen_id)`; WITH CHECK: `—`

## `tinh_thanh`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `ma_dinh_danh` | `character varying(30)` | Không | — | UNIQUE | — |
| `ten` | `character varying(150)` | Có | — | — | — |
| `dang_hoat_dong` | `boolean` | Có | `true` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `tinh_thanh_pkey`: `PRIMARY KEY (id)`
- `tinh_thanh_ma_dinh_danh_key`: `UNIQUE (ma_dinh_danh)`

### Indexes
- `tinh_thanh_ma_dinh_danh_key`\n\n  ```sql\n  CREATE UNIQUE INDEX tinh_thanh_ma_dinh_danh_key ON public.tinh_thanh USING btree (ma_dinh_danh)\n  ```
- `tinh_thanh_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX tinh_thanh_pkey ON public.tinh_thanh USING btree (id)\n  ```

### RLS Policies
- Không có

## `tre_nho`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK, UNIQUE | — |
| `phu_huynh_id` | `bigint` | Có | — | FK → public.phu_huynh, UNIQUE | — |
| `ho_ten` | `character varying(255)` | Có | — | — | — |
| `ngay_sinh` | `date` | Không | — | — | — |
| `gioi_tinh` | `character varying(20)` | Không | — | — | — |
| `di_ung` | `text` | Không | — | — | — |
| `tinh_cach` | `text` | Không | — | — | — |
| `luu_y_dac_biet` | `text` | Không | — | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `tre_nho_gioi_tinh_check`: `CHECK (((gioi_tinh)::text = ANY ((ARRAY['NAM'::character varying, 'NU'::character varying, 'KHAC'::character varying, 'CHUA_RO'::character varying])::text[])))`
- `tre_nho_phu_huynh_id_fkey`: `FOREIGN KEY (phu_huynh_id) REFERENCES phu_huynh(id) ON DELETE RESTRICT`
- `tre_nho_pkey`: `PRIMARY KEY (id)`
- `tre_nho_id_phu_huynh_id_key`: `UNIQUE (id, phu_huynh_id)`

### Indexes
- `idx_tre_nho_phu_huynh`\n\n  ```sql\n  CREATE INDEX idx_tre_nho_phu_huynh ON public.tre_nho USING btree (phu_huynh_id)\n  ```
- `tre_nho_id_phu_huynh_id_key`\n\n  ```sql\n  CREATE UNIQUE INDEX tre_nho_id_phu_huynh_id_key ON public.tre_nho USING btree (id, phu_huynh_id)\n  ```
- `tre_nho_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX tre_nho_pkey ON public.tre_nho USING btree (id)\n  ```

### RLS Policies
- Không có

## `users`

**Mô tả:** Chưa có mô tả

**RLS:** Enabled

| Column | Data type | Required | Default / Identity | Key | Description |
|---|---|---|---|---|---|
| `id` | `bigint` | Có | IDENTITY BY DEFAULT | PK | — |
| `name` | `character varying(255)` | Có | — | — | — |
| `email` | `character varying(255)` | Có | — | UNIQUE | — |
| `email_verified_at` | `timestamp with time zone` | Không | — | — | — |
| `password` | `character varying(255)` | Có | — | — | — |
| `remember_token` | `character varying(100)` | Không | — | — | — |
| `role` | `character varying(30)` | Có | `'ADMIN'::character varying` | — | — |
| `is_active` | `boolean` | Có | `true` | — | — |
| `created_at` | `timestamp with time zone` | Có | `now()` | — | — |
| `updated_at` | `timestamp with time zone` | Có | `now()` | — | — |

### Constraints
- `users_role_check`: `CHECK (((role)::text = ANY ((ARRAY['SUPER_ADMIN'::character varying, 'ADMIN'::character varying, 'MODERATOR'::character varying, 'FINANCE'::character varying])::text[])))`
- `users_pkey`: `PRIMARY KEY (id)`
- `users_email_key`: `UNIQUE (email)`

### Indexes
- `users_email_key`\n\n  ```sql\n  CREATE UNIQUE INDEX users_email_key ON public.users USING btree (email)\n  ```
- `users_pkey`\n\n  ```sql\n  CREATE UNIQUE INDEX users_pkey ON public.users USING btree (id)\n  ```

### RLS Policies
- Không có
