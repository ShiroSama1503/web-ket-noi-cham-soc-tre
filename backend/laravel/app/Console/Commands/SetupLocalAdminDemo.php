<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SetupLocalAdminDemo extends Command
{
    protected $signature = 'demo:setup-admin';

    protected $description = 'Create disposable sample data for the local Filament admin demo';

    public function handle(): int
    {
        if (! app()->environment('local') || config('database.default') !== 'sqlite') {
            $this->error('Demo setup is restricted to the local SQLite environment.');

            return self::FAILURE;
        }

        $databasePath = config('database.connections.sqlite.database');

        if (
            $databasePath !== ':memory:'
            && ! is_file($databasePath)
            && ! touch($databasePath)
        ) {
            $this->error('Could not create the local SQLite demo database.');

            return self::FAILURE;
        }

        $tables = [
            'users',
            'nguoi_dung',
            'nguoi_giu_tre',
            'danh_muc_ky_nang',
            'bang_cap_xac_thuc',
            'don_dat_lich',
        ];

        $existingTables = array_filter(
            $tables,
            fn (string $table): bool => Schema::hasTable($table),
        );

        if ($existingTables !== []) {
            $this->error('Demo tables already exist; no data was changed.');
            $this->line('Existing tables: '.implode(', ', $existingTables));
            $this->line('Use an empty local SQLite database. This command never drops tables.');

            return self::FAILURE;
        }

        $this->createTables();

        $password = Str::password(24);
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Demo Super Admin',
            'email' => 'admin-demo@example.test',
            'email_verified_at' => now(),
            'password' => Hash::make($password),
            'role' => 'SUPER_ADMIN',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seedSampleData($adminId);

        $this->info('Local demo is ready. No Supabase connection or real records were used.');
        $this->line('Login: admin-demo@example.test');
        $this->line('Temporary password: '.$password);
        $this->line('Sign in at http://127.0.0.1:8000/admin');
        $this->newLine();
        $this->warn('This sample account is only for local demonstration. Do not reuse its password.');

        return self::SUCCESS;
    }

    private function createTables(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('ADMIN');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestampsTz();
        });

        Schema::create('nguoi_dung', function (Blueprint $table): void {
            $table->id();
            $table->uuid('auth_id')->unique();
            $table->string('ho_ten');
            $table->string('email')->unique();
            $table->string('so_dien_thoai')->nullable();
            $table->string('vai_tro');
            $table->string('trang_thai');
            $table->timestampsTz();
        });

        Schema::create('nguoi_giu_tre', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung');
            $table->string('trang_thai_kyc');
            $table->timestampsTz();
        });

        Schema::create('danh_muc_ky_nang', function (Blueprint $table): void {
            $table->id();
            $table->string('ten')->unique();
            $table->string('ma_slug')->unique()->nullable();
            $table->string('nhom_ky_nang');
            $table->text('mo_ta')->nullable();
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestampsTz();
        });

        Schema::create('bang_cap_xac_thuc', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre');
            $table->string('loai_giay_to');
            $table->string('ten_giay_to');
            $table->text('duong_dan_storage');
            $table->string('trang_thai_duyet');
            $table->foreignId('admin_duyet_id')->nullable()->constrained('users');
            $table->text('ly_do_tu_choi')->nullable();
            $table->timestampTz('thoi_diem_duyet')->nullable();
            $table->timestampsTz();
        });

        Schema::create('don_dat_lich', function (Blueprint $table): void {
            $table->id();
            $table->string('trang_thai');
            $table->timestampsTz();
        });

    }

    private function seedSampleData(int $adminId): void
    {
        $caregivers = [];

        foreach ([
            ['Nguyễn Minh Anh', 'minh-anh@example.test', '0900000001', 'VERIFIED'],
            ['Trần Gia Bảo', 'gia-bao@example.test', '0900000002', 'PENDING'],
        ] as [$name, $email, $phone, $kycStatus]) {
            $userId = DB::table('nguoi_dung')->insertGetId([
                'auth_id' => (string) Str::uuid(),
                'ho_ten' => $name,
                'email' => $email,
                'so_dien_thoai' => $phone,
                'vai_tro' => 'NGUOI_GIU_TRE',
                'trang_thai' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $caregivers[] = DB::table('nguoi_giu_tre')->insertGetId([
                'nguoi_dung_id' => $userId,
                'trang_thai_kyc' => $kycStatus,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('nguoi_dung')->insert([
            'auth_id' => (string) Str::uuid(),
            'ho_ten' => 'Lê Thu Hà',
            'email' => 'thu-ha@example.test',
            'so_dien_thoai' => '0900000003',
            'vai_tro' => 'PHU_HUYNH',
            'trang_thai' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            ['Chăm sóc trẻ nhỏ', 'CHAM_SOC', 'Kỹ năng chăm sóc an toàn phù hợp từng độ tuổi.'],
            ['Tiếng Anh giao tiếp', 'NGOAI_NGU', 'Hỗ trợ bé làm quen với tiếng Anh.'],
            ['Toán tiểu học', 'HOC_VAN', 'Ôn tập và hỗ trợ kiến thức toán tiểu học.'],
            ['Vẽ sáng tạo', 'NANG_KHIEU', 'Hoạt động mỹ thuật và sáng tạo cho trẻ.'],
            ['Bơi lội', 'THE_THAO', 'Kỹ năng vận động và an toàn dưới nước.'],
        ] as [$name, $group, $description]) {
            DB::table('danh_muc_ky_nang')->insert([
                'ten' => $name,
                'ma_slug' => Str::slug($name),
                'nhom_ky_nang' => $group,
                'mo_ta' => $description,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $sampleDocument = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="720" height="420" viewBox="0 0 720 420">
  <rect width="720" height="420" rx="28" fill="#eff6ff"/>
  <rect x="30" y="30" width="660" height="360" rx="20" fill="#fff" stroke="#2563eb" stroke-width="4"/>
  <text x="360" y="145" text-anchor="middle" fill="#1e3a8a" font-family="Arial,sans-serif" font-size="32" font-weight="700">TAI LIEU MINH HOA</text>
  <text x="360" y="210" text-anchor="middle" fill="#334155" font-family="Arial,sans-serif" font-size="25">DU LIEU DEMO - KHONG PHAI CCCD THAT</text>
  <text x="360" y="285" text-anchor="middle" fill="#64748b" font-family="Arial,sans-serif" font-size="22">Kết Nối Chăm Sóc Trẻ</text>
</svg>
SVG;

        foreach ([$caregivers[0], $caregivers[1]] as $index => $caregiverId) {
            foreach (['CCCD_MAT_TRUOC', 'CCCD_MAT_SAU'] as $side => $documentType) {
                $storagePath = 'demo/kyc-'.($index + 1).'-'.$side.'.svg';
                $written = Storage::disk('local')->put($storagePath, $sampleDocument);

                if (! $written) {
                    throw new \RuntimeException('Could not write the local sample KYC document.');
                }

                DB::table('bang_cap_xac_thuc')->insert([
                    'nguoi_giu_tre_id' => $caregiverId,
                    'loai_giay_to' => $documentType,
                    'ten_giay_to' => $index === 0 ? 'Giấy tờ minh họa đã duyệt' : 'Giấy tờ minh họa đang chờ duyệt',
                    'duong_dan_storage' => $storagePath,
                    'trang_thai_duyet' => $index === 0 ? 'APPROVED' : 'PENDING',
                    'admin_duyet_id' => $index === 0 ? $adminId : null,
                    'thoi_diem_duyet' => $index === 0 ? now() : null,
                    'created_at' => now()->subDays(2 - $index),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('don_dat_lich')->insert([
            ['trang_thai' => 'CONFIRMED', 'created_at' => now()->subDay(), 'updated_at' => now()],
            ['trang_thai' => 'COMPLETED', 'created_at' => now()->subDays(3), 'updated_at' => now()],
        ]);

    }
}
