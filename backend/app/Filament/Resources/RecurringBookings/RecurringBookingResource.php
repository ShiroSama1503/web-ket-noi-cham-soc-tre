<?php

namespace App\Filament\Resources\RecurringBookings;

use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiLichDinhKy;
use App\Models\LichDinhKy;
use App\Services\BusinessTime;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RecurringBookingResource extends Resource
{
    protected static ?string $model = LichDinhKy::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $navigationLabel = 'Lịch định kỳ';

    protected static ?string $modelLabel = 'lịch định kỳ';

    protected static ?string $pluralModelLabel = 'lịch định kỳ';

    protected static string|\UnitEnum|null $navigationGroup = 'Đơn và vận hành';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin chuỗi')
                ->columns(2)
                ->schema([
                    TextEntry::make('id')->label('Mã chuỗi')->prefix('DK '),
                    TextEntry::make('trang_thai')->label('Trạng thái')->badge()
                        ->formatStateUsing(fn (TrangThaiLichDinhKy $state): string => $state->label()),
                    TextEntry::make('phuHuynh.nguoiDung.ho_ten')->label('Phụ huynh'),
                    TextEntry::make('nguoiGiuTre.nguoiDung.ho_ten')->label('Người giữ trẻ'),
                    TextEntry::make('treNho.ho_ten')->label('Bé'),
                    TextEntry::make('bangGiaDichVu.ten_goi_dich_vu')->label('Gói dịch vụ'),
                    TextEntry::make('lich')->label('Lịch lặp')
                        ->state(fn (LichDinhKy $record): string => 'Thứ '.$record->thu_trong_tuan.' · '
                            .substr($record->gio_bat_dau, 0, 5).'–'.substr($record->gio_ket_thuc, 0, 5)),
                    TextEntry::make('ngay_bat_dau')->label('Ngày bắt đầu')->date('d/m/Y'),
                    TextEntry::make('tong_so_buoi')->label('Tổng số buổi'),
                    TextEntry::make('so_buoi_hoan_thanh')->label('Số buổi hoàn thành')
                        ->state(fn (LichDinhKy $record): int => $record->buoi->where('trang_thai', 'COMPLETED')->count()),
                    TextEntry::make('ly_do')->label('Lý do')->placeholder('Không có'),
                ]),
            Section::make('Các buổi')
                ->schema([
                    TextEntry::make('buoi_tom_tat')
                        ->hiddenLabel()
                        ->state(fn (LichDinhKy $record): array => $record->buoi
                            ->map(fn ($booking): string => '#'.$booking->id.' · '.($booking->thoi_gian_bat_dau ? BusinessTime::toLocal($booking->thoi_gian_bat_dau)->format('d/m/Y H:i') : '')
                                .' · '.$booking->trang_thai->label())
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa tạo buổi'),
                ]),
            Section::make('Thanh toán theo đợt')
                ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false)
                ->schema([
                    TextEntry::make('giao_dich_tom_tat')
                        ->hiddenLabel()
                        ->state(fn (LichDinhKy $record): array => $record->giaoDich
                            ->map(fn ($transaction): string => 'Đợt '.$transaction->dot_thanh_toan.' · '
                                .$transaction->loai_giao_dich->label().' · '.number_format($transaction->so_tien).' ₫ · '
                                .$transaction->trang_thai->label())
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có giao dịch'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Mã')->formatStateUsing(fn ($state): string => 'DK '.$state)->sortable(),
                TextColumn::make('phuHuynh.nguoiDung.ho_ten')->label('Phụ huynh')->searchable(),
                TextColumn::make('nguoiGiuTre.nguoiDung.ho_ten')->label('Người giữ trẻ')->searchable(),
                TextColumn::make('treNho.ho_ten')->label('Bé'),
                TextColumn::make('lich')->label('Lịch lặp')
                    ->state(fn (LichDinhKy $record): string => 'Thứ '.$record->thu_trong_tuan.' · '
                        .substr($record->gio_bat_dau, 0, 5).'–'.substr($record->gio_ket_thuc, 0, 5)),
                TextColumn::make('buoi_count')->label('Buổi hoàn thành / tổng')
                    ->state(fn (LichDinhKy $record): string => $record->buoi->where('trang_thai', 'COMPLETED')->count().' / '.$record->tong_so_buoi),
                TextColumn::make('trang_thai')->label('Trạng thái chuỗi')->badge()
                    ->formatStateUsing(fn (TrangThaiLichDinhKy $state): string => $state->label()),
                TextColumn::make('giao_dich_tom_tat')->label('Đợt thanh toán')
                    ->state(fn (LichDinhKy $record): string => $record->giaoDich
                        ->sortByDesc('dot_thanh_toan')
                        ->first()?->dot_thanh_toan
                        ? 'Đợt '.$record->giaoDich->max('dot_thanh_toan')
                        : '—')
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
                TextColumn::make('tinh_trang_thanh_toan')->label('Trạng thái thanh toán')
                    ->state(fn (LichDinhKy $record): string => $record->giaoDich->sortByDesc('dot_thanh_toan')->first()?->trang_thai?->label() ?? '—')
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
            ])
            ->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')
                    ->options(collect(TrangThaiLichDinhKy::cases())
                        ->mapWithKeys(fn (TrangThaiLichDinhKy $state): array => [$state->value => $state->label()])),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (LichDinhKy $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'phuHuynh.nguoiDung',
            'nguoiGiuTre.nguoiDung',
            'treNho',
            'bangGiaDichVu',
            'buoi',
            'giaoDich',
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRecurringBookings::route('/'),
            'view' => Pages\ViewRecurringBooking::route('/{record}'),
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
