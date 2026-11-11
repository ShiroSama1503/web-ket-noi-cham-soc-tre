<?php

namespace App\Enums;

/** Quyền quản trị theo ma trận 06 §1. */
enum QuyenAdmin: string
{
    case DASHBOARD_VAN_HANH = 'dashboard_van_hanh';
    case DASHBOARD_TAI_CHINH = 'dashboard_tai_chinh';
    case QUAN_LY_TAI_KHOAN_ADMIN = 'quan_ly_tai_khoan_admin';
    case XEM_TAI_KHOAN_UNG_DUNG = 'xem_tai_khoan_ung_dung';
    case KHOA_TAI_KHOAN_UNG_DUNG = 'khoa_tai_khoan_ung_dung';
    case KIEM_DUYET_KYC = 'kiem_duyet_kyc';
    case HUY_XAC_MINH_KYC = 'huy_xac_minh_kyc';
    case QUAN_LY_DANH_MUC_KY_NANG = 'quan_ly_danh_muc_ky_nang';
    case XEM_DON = 'xem_don';
    case HUY_DON = 'huy_don';
    case XEM_GIAO_DICH = 'xem_giao_dich';
    case XEM_VI = 'xem_vi';
    case DIEU_CHINH_VI = 'dieu_chinh_vi';
    case XEM_KHIEU_NAI = 'xem_khieu_nai';
    case QUYET_DINH_KHIEU_NAI = 'quyet_dinh_khieu_nai';
    case CAI_DAT_THANH_TOAN = 'cai_dat_thanh_toan';
    case AN_DANH_GIA = 'an_danh_gia';
    case QUAN_LY_DIA_GIOI = 'quan_ly_dia_gioi';

    /** @return list<VaiTroAdmin> */
    public function vaiTros(): array
    {
        return match ($this) {
            self::DASHBOARD_VAN_HANH => [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],

            self::DASHBOARD_TAI_CHINH => [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::FINANCE],

            self::XEM_GIAO_DICH,
            self::XEM_VI,
            self::DIEU_CHINH_VI => [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::FINANCE],

            self::QUAN_LY_TAI_KHOAN_ADMIN,
            self::KHOA_TAI_KHOAN_UNG_DUNG,
            self::HUY_XAC_MINH_KYC,
            self::HUY_DON,
            self::QUAN_LY_DIA_GIOI => [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN],

            self::XEM_TAI_KHOAN_UNG_DUNG,
            self::XEM_DON => VaiTroAdmin::cases(),

            self::XEM_KHIEU_NAI => VaiTroAdmin::cases(),

            self::KIEM_DUYET_KYC,
            self::QUAN_LY_DANH_MUC_KY_NANG,
            self::QUYET_DINH_KHIEU_NAI,
            self::AN_DANH_GIA => [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],

            self::CAI_DAT_THANH_TOAN => [VaiTroAdmin::SUPER_ADMIN],
        };
    }
}
