<?php

namespace App\Filament\Resources\ApplicationUsers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApplicationUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ho_ten')
                    ->label('Họ tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vai_tro')
                    ->label('Vai trò')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'PHU_HUYNH' => 'Phụ huynh',
                        'NGUOI_GIU_TRE' => 'Người giữ trẻ / Gia sư',
                        default => $state,
                    })
                    ->sortable(),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái tài khoản')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVE' => 'success',
                        'SUSPENDED' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('caregiverProfile.trang_thai_kyc')
                    ->label('Verified Badge / KYC')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'VERIFIED' => 'Đã xác minh',
                        'PENDING' => 'Chờ xác minh',
                        'REJECTED' => 'Bị từ chối',
                        'NOT_SUBMITTED' => 'Chưa gửi',
                        default => '—',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'VERIFIED' => 'success',
                        'PENDING' => 'warning',
                        'REJECTED' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('vai_tro')
                    ->label('Vai trò')
                    ->options([
                        'PHU_HUYNH' => 'Phụ huynh',
                        'NGUOI_GIU_TRE' => 'Người giữ trẻ / Gia sư',
                    ]),
                SelectFilter::make('trang_thai')
                    ->label('Trạng thái tài khoản')
                    ->options([
                        'ACTIVE' => 'Đang hoạt động',
                        'SUSPENDED' => 'Tạm khóa',
                        'INACTIVE' => 'Ngừng hoạt động',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Cập nhật trạng thái')
                    ->visible(fn (): bool => in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN'], true)),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
