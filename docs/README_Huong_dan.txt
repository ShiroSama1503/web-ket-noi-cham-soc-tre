BO TAI LIEU THIET KE CSDL V2 - WEB KET NOI PHU HUYNH VA NGUOI GIU TRE

CAC FILE
1. Thiet_ke_CSDL_Web_Ket_noi_Phu_huynh_Nguoi_giu_tre_V2_Final.docx
   Tai lieu thuyet minh: 22 bang, truong du lieu, quan he, trang thai don, thanh toan,
   bao mat, RLS va nhung quy tac can xu ly o backend.

2. schema_v2_final.sql
   DDL PostgreSQL tao 22 bang nghiep vu, khoa, CHECK constraints, chi muc va
   ràng buoc EXCLUDE USING GIST de ngan trung ca da duoc chap nhan/xac nhan/dang thuc hien.

3. rls_policies.sql
   Mau RLS co ban. Chay sau schema_v2_final.sql. Cac bang khong co policy tuong ung
   se khong mo truy cap truc tiep cho role authenticated qua RLS.

4. schema_v2_final.dbml
   Mo hinh quan he de import vao cong cu ho tro DBML/ERD. Cac rang buoc CHECK va
   EXCLUDE chi tiet duoc the hien day du trong file SQL.

THU TU DE XUAT
1. Tao mot project Supabase dev rieng, chua co cac bang cung ten.
2. Kiem tra va chinh schema_v2_final.sql theo ten bang/cu phap va quy uoc cua project.
3. Chay schema_v2_final.sql trong SQL Editor tren moi truong dev.
4. Chay rls_policies.sql sau khi cac bang da duoc tao.
5. Test bang cac tai khoan gia lap rieng: phu huynh A, phu huynh B, nguoi giu tre A,
   nguoi giu tre B va admin; kiem tra khong doc/ghi cheo du lieu.
6. Cau hinh private Storage buckets va policy cho Storage; SQL nay khong tu tao bucket.
7. Tich hop Laravel va kiem tra cac state transition, thanh toan/webhook, cap signed URL,
   kiem tra lich ranh/nghi va phan quyen truoc khi van hanh.

CAN LUU Y
- Chua chay SQL tren Supabase that; day la bo DDL/policy mau da duoc ra soat thiet ke.
- Schema duoc viet cho moi truong moi. CREATE TABLE IF NOT EXISTS khong sua cau truc bang
  da ton tai; constraint EXCLUDE cung khong idempotent neu chay lap lai.
- Tuyet doi khong dua Supabase service_role key vao Next.js/trinh duyet.
- Bang users la tai khoan Laravel/Filament Admin; nguoi_dung la tai khoan phu huynh /
  nguoi giu tre gan Supabase Auth qua auth_id.
- Nhom can chot thoi diem nguoi giu tre duoc xem thong tin suc khoe/di ung cua tre:
  tai lieu V2 vua de cap viec xem de chuan bi, vua gioi han khi ca lam thuc te dang dien ra.
- Laravel phai kiem tra cac chuyen trang thai don hop le; tinh tong tien/coc o server;
  webhook phai xac thuc nha cung cap va xu ly idempotent.
