<?php

namespace App\Filament\Resources\Disputes;

use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiKhieuNai;
use App\Models\KhieuNai;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DisputeResource extends Resource
{
    /** Quan hệ mà bảng và trang chi tiết cần; trang chi tiết nạp lại sau mỗi thao tác. */
    public const QUAN_HE = [
        'nguoiTao',
        'adminXuLy',
        'donDatLich.phuHuynh.nguoiDung',
        'donDatLich.nguoiGiuTre.nguoiDung',
        'donDatLich.giaoDich',
        'donDatLich.nhatKy.nguoiDung',
        'donDatLich.lichSuTrangThai.admin',
        'donDatLich.lichSuTrangThai.nguoiDung',
    ];

    protected static ?string $model = KhieuNai::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Khiếu nại';

    protected static ?string $modelLabel = 'khiếu nại';

    protected static ?string $pluralModelLabel = 'khiếu nại';

    protected static string|\UnitEnum|null $navigationGroup = 'Đơn và vận hành';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Mã')->sortable(),
                TextColumn::make('don_dat_lich_id')->label('Đơn')
                    ->formatStateUsing(fn ($state): string => '#'.$state)
                    ->sortable(),
                TextColumn::make('loai')->label('Loại')->badge()
                    ->formatStateUsing(fn ($state): string => $state->label()),
                TextColumn::make('nguoiTao.ho_ten')->label('Người tạo')->searchable(),
                TextColumn::make('ben_kia')->label('Bên kia')
                    ->state(fn (KhieuNai $record): string => $record->nguoiTao->id === $record->donDatLich->phuHuynh->nguoi_dung_id
                        ? $record->donDatLich->nguoiGiuTre->nguoiDung->ho_ten
                        : $record->donDatLich->phuHuynh->nguoiDung->ho_ten)
                    ->searchable(),
                TextColumn::make('so_tien_dang_giu')->label('Số tiền đang giữ')
                    ->state(fn (KhieuNai $record): int => $record->donDatLich->so_tien_da_tra)
                    ->money('VND', locale: 'vi')
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
                TextColumn::make('created_at')->label('Thời gian chờ')
                    ->since()
                    ->color(fn (KhieuNai $record): string => $record->created_at->diffInHours(now()) > 72 ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (TrangThaiKhieuNai $state): string => $state->label()),
            ])
            ->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(collect(TrangThaiKhieuNai::cases())
                    ->mapWithKeys(fn (TrangThaiKhieuNai $state): array => [$state->value => $state->label()]))
                    ->default(TrangThaiKhieuNai::MO->value),
            ])
            ->defaultSort('created_at', 'asc')
            ->recordUrl(fn (KhieuNai $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(self::QUAN_HE);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDisputes::route('/'),
            'view' => Pages\ViewDispute::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', static::getModel()) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('view', $record) ?? false;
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
