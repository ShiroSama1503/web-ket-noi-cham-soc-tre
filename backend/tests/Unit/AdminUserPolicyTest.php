<?php

namespace Tests\Unit;

use App\Enums\VaiTroAdmin;
use App\Models\User;
use App\Policies\Admin\UserPolicy;
use Tests\TestCase;

class AdminUserPolicyTest extends TestCase
{
    public function test_admin_co_the_quan_ly_tai_khoan_tru_super_admin(): void
    {
        $policy = new UserPolicy;
        $admin = new User(['role' => VaiTroAdmin::ADMIN]);
        $superAdmin = new User(['role' => VaiTroAdmin::SUPER_ADMIN]);
        $moderator = new User(['role' => VaiTroAdmin::MODERATOR]);

        $this->assertTrue($policy->viewAny($admin));
        $this->assertTrue($policy->create($admin));
        $this->assertTrue($policy->update($admin, $moderator));
        $this->assertFalse($policy->update($admin, $superAdmin));
        $this->assertTrue($policy->update($superAdmin, $admin));
        $this->assertFalse($policy->delete($superAdmin, $admin));
        $this->assertFalse($policy->deleteAny($superAdmin));
    }

    public function test_tai_khoan_admin_khong_hoat_dong_bi_tu_choi_truoc_chinh_sach(): void
    {
        $policy = new UserPolicy;
        $inactiveAdmin = new User(['role' => VaiTroAdmin::SUPER_ADMIN, 'is_active' => false]);

        $this->assertFalse($policy->before($inactiveAdmin));
        $this->assertFalse($policy->viewAny($inactiveAdmin));
    }
}
