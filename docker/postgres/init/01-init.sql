-- ============================================================
-- Chạy 1 lần duy nhất khi volume Postgres còn trống.
-- Đang kết nối sẵn vào DB "carenest" với user "carenest".
-- ============================================================

-- (1) Bật btree_gist cho DB dev
CREATE EXTENSION IF NOT EXISTS btree_gist;

-- (2) Tạo DB test, chủ sở hữu là carenest
CREATE DATABASE carenest_test OWNER carenest;

-- (3) Chuyển sang DB test (lệnh của psql, không phải SQL chuẩn)
\connect carenest_test

-- (4) Bật btree_gist cho DB test
CREATE EXTENSION IF NOT EXISTS btree_gist;
