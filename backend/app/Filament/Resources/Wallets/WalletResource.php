<?php

namespace App\Filament\Resources\Wallets;

use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiTaiKhoan;
use App\Enums\VaiTro;
use App\Models\NguoiDung;
use App\Services\BusinessTime;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WalletResource extends Resource
{
    protected static ?string $model = NguoiDung::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static ?string $navigationLabel = 'Ví người dùng';

    protected static ?string $modelLabel = 'ví người dùng';

    protected static ?string $pluralModelLabel = 'ví người dùng';

    protected static string|\UnitEnum|null $navigationGroup = 'Tài chính';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Số dư ví')
                ->columns(2)
                ->schema([
                    TextEntry::make('ho_ten')->label('Người dùng'),
                    TextEntry::make('vai_tro')->label('Vai trò')->formatStateUsing(fn (VaiTro $state): string => $state->label()),
                    TextEntry::make('so_du_vi')->label('Số dư')->money('VND', locale: 'vi'),
                    TextEntry::make('trang_thai')->label('Trạng thái tài khoản')
                        ->formatStateUsing(fn (TrangThaiTaiKhoan $state): string => $state->label()),
                ]),
            Section::make('Lịch sử biến động ví (50 giao dịch gần nhất)')
                ->schema([
                    TextEntry::make('bien_dong_tom_tat')
                        ->hiddenLabel()
                        ->state(fn (NguoiDung $record): array => $record->bienDongVi()
                            ->with('admin')
                            ->latest('created_at')
                            ->limit(50)
                            ->get()
                            ->map(fn ($entry): string => BusinessTime::toLocal($entry->created_at)->format('d/m/Y H:i')
                                .' · '.$entry->loai->label()
                                .' · '.number_format($entry->so_tien).' ₫'
                                .' · số dư '.number_format($entry->so_du_sau).' ₫'
                                .($entry->admin ? ' · '.$entry->admin->name : '')
                                .($entry->ghi_chu ? ' · '.$entry->ghi_chu : ''))
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có biến động ví'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ho_ten')->label('Người dùng')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('vai_tro')->label('Vai trò')->badge()->formatStateUsing(fn (VaiTro $state): string => $state->label()),
                TextColumn::make('so_du_vi')->label('Số dư ví')->money('VND', locale: 'vi')->sortable(),
                TextColumn::make('trang_thai')->label('Trạng thái')
                    ->formatStateUsing(fn (TrangThaiTaiKhoan $state): string => $state->label()),
            ])
            ->filters([
                SelectFilter::make('vai_tro')->label('Vai trò')->options([
                    VaiTro::PHU_HUYNH->value => VaiTro::PHU_HUYNH->label(),
                    VaiTro::NGUOI_GIU_TRE->value => VaiTro::NGUOI_GIU_TRE->label(),
                ]),
            ])
            ->defaultSort('ho_ten')
            ->recordUrl(fn (NguoiDung $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWallets::route('/'),
            'view' => Pages\ViewWallet::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->coQuyen(QuyenAdmin::XEM_VI) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('viewWallet', $record) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
