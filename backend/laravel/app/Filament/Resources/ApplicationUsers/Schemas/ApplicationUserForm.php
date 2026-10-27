<?php

namespace App\Filament\Resources\ApplicationUsers\Schemas;

use App\Models\ApplicationUser;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class ApplicationUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('ho_ten')
                    ->label('Họ tên')
                    ->content(fn (ApplicationUser $record): string => $record->ho_ten),
                Placeholder::make('email')
                    ->label('Email')
                    ->content(fn (ApplicationUser $record): string => $record->email),
                Placeholder::make('vai_tro')
                    ->label('Vai trò')
                    ->content(fn (ApplicationUser $record): string => match ($record->vai_tro) {
                        'PHU_HUYNH' => 'Phụ huynh',
                        'NGUOI_GIU_TRE' => 'Người giữ trẻ / Gia sư',
                        default => $record->vai_tro,
                    }),
                Select::make('trang_thai')
                    ->label('Trạng thái tài khoản')
                    ->options([
                        'ACTIVE' => 'Đang hoạt động',
                        'SUSPENDED' => 'Tạm khóa',
                        'INACTIVE' => 'Ngừng hoạt động',
                    ])
                    ->rule('in:ACTIVE,SUSPENDED,INACTIVE')
                    ->required(),
            ]);
    }
}
