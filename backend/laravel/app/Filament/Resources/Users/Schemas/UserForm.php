<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        $roles = [
            'ADMIN' => 'Admin',
            'MODERATOR' => 'Kiểm duyệt viên',
            'FINANCE' => 'Tài chính',
        ];

        if (auth()->user()?->role === 'SUPER_ADMIN') {
            $roles = ['SUPER_ADMIN' => 'Super Admin'] + $roles;
        }

        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Họ tên')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Vai trò')
                    ->options($roles)
                    ->required(),
                TextInput::make('password')
                    ->label('Mật khẩu')
                    ->password()
                    ->revealable()
                    ->rule(Password::min(12))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->maxLength(255)
                    ->helperText('Tối thiểu 12 ký tự. Để trống khi sửa nếu không đổi mật khẩu.'),
                Toggle::make('is_active')
                    ->label('Tài khoản đang hoạt động')
                    ->default(true)
                    ->required(),
            ]);
    }
}
