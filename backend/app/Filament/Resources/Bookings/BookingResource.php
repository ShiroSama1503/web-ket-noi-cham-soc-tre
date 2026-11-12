<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\PhuongThucThanhToan;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiTamGiu;
use App\Models\DonDatLich;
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

class BookingResource extends Resource
{
    protected static ?string $model = DonDatLich::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Đơn đặt lịch';

    protected static ?string $modelLabel = 'đơn đặt lịch';

    protected static ?string $pluralModelLabel = 'đơn đặt lịch';

    protected static string|\UnitEnum|null $navigationGroup = 'Đơn và vận hành';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin đơn')
                ->columns(2)
                ->schema([
                    TextEntry::make('id')->label('Mã đơn')->prefix('#'),
                    TextEntry::make('trang_thai')->label('Trạng thái')->badge()
                        ->formatStateUsing(fn (TrangThaiDon $state): string => $state->label())
                        ->color(fn (TrangThaiDon $state): string => $state->color()),
                    TextEntry::make('phuHuynh.nguoiDung.ho_ten')->label('Phụ huynh'),
                    TextEntry::make('nguoiGiuTre.nguoiDung.ho_ten')->label('Người giữ trẻ'),
                    TextEntry::make('treNho.ho_ten')->label('Bé'),
                    TextEntry::make('ten_goi_dich_vu_snapshot')->label('Gói dịch vụ'),
                    TextEntry::make('thoi_gian_bat_dau')->label('Bắt đầu')->dateTime('d/m/Y H:i'),
                    TextEntry::make('thoi_gian_ket_thuc')->label('Kết thúc')->dateTime('d/m/Y H:i'),
                    TextEntry::make('dia_chi_cham_soc')->label('Địa chỉ chăm sóc'),
                    TextEntry::make('ghi_chu_yeu_cau')->label('Ghi chú')->placeholder('Không có'),
                ]),
            Section::make('Tiền của đơn')
                ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false)
                ->columns(3)
                ->schema([
                    TextEntry::make('phuong_thuc_thanh_toan')->label('Phương thức')->badge()
                        ->formatStateUsing(fn (PhuongThucThanhToan $state): string => $state->label()),
                    TextEntry::make('tong_tien')->label('Tổng tiền')->money('VND', locale: 'vi'),
                    TextEntry::make('so_tien_da_tra')->label('Đã thanh toán')->money('VND', locale: 'vi'),
                    TextEntry::make('trang_thai_tam_giu')->label('Trạng thái escrow')->badge()
                        ->formatStateUsing(fn (TrangThaiTamGiu $state): string => $state->label()),
                    TextEntry::make('phi_nen_tang')->label('Phí nền tảng')->money('VND', locale: 'vi'),
                    TextEntry::make('tien_nguoi_giu_tre_nhan')->label('Người giữ trẻ nhận')->money('VND', locale: 'vi'),
                    TextEntry::make('phi_huy')->label('Phí hủy')->money('VND', locale: 'vi')->placeholder('—'),
                    TextEntry::make('so_tien_hoan')->label('Tiền hoàn')->money('VND', locale: 'vi')->placeholder('—'),
                    TextEntry::make('giao_dich_tom_tat')
                        ->label('Giao dịch liên quan')
                        ->state(fn (DonDatLich $record): array => $record->giaoDich
                            ->map(fn ($transaction): string => $transaction->loai_giao_dich->label().' · '.number_format($transaction->so_tien).' ₫ · '.$transaction->trang_thai->label())
                            ->all())
                        ->listWithLineBreaks()
                        ->columnSpanFull()
                        ->placeholder('Chưa có giao dịch'),
                ]),
            Section::make('Lịch sử trạng thái')
                ->schema([
                    TextEntry::make('lich_su_tom_tat')
                        ->hiddenLabel()
                        ->state(fn (DonDatLich $record): array => $record->lichSuTrangThai
                            ->map(fn ($history): string => implode(' → ', [
                                $history->trang_thai_cu?->label() ?? '—',
                                $history->trang_thai_moi->label(),
                            ]).' · '.($history->loai_tac_nhan?->label() ?? '—')
                                .' · '.($history->admin?->name ?? $history->nguoiDung?->ho_ten ?? 'Hệ thống')
                                .' · '.($history->ly_do ?? 'Không có lý do')
                                .' · '.($history->created_at ? BusinessTime::toLocal($history->created_at)->format('d/m/Y H:i') : ''))
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có lịch sử'),
                ]),
            Section::make('Nhật ký ca')
                ->schema([
                    TextEntry::make('nhat_ky_tom_tat')
                        ->hiddenLabel()
                        ->state(fn (DonDatLich $record): array => $record->nhatKy
                            ->map(fn ($entry): string => ($entry->thoi_diem ? BusinessTime::toLocal($entry->thoi_diem)->format('d/m/Y H:i') : '').' · '.$entry->nguoiDung?->ho_ten.': '.$entry->noi_dung)
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có nhật ký'),
                ]),
            Section::make('Đánh giá')
                ->schema([
                    TextEntry::make('danh_gia_tom_tat')
                        ->hiddenLabel()
                        ->state(fn (DonDatLich $record): array => $record->danhGia
                            ->map(fn ($review): string => $review->diem_tong.'/5 · '.($review->nhan_xet ?: 'Không có nhận xét'))
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có đánh giá'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Mã đơn')->prefix('#')->sortable(),
                TextColumn::make('phuHuynh.nguoiDung.ho_ten')->label('Phụ huynh')->searchable(),
                TextColumn::make('nguoiGiuTre.nguoiDung.ho_ten')->label('Người giữ trẻ')->searchable(),
                TextColumn::make('treNho.ho_ten')->label('Bé'),
                TextColumn::make('thoi_gian_bat_dau')->label('Thời gian ca')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('ten_goi_dich_vu_snapshot')->label('Gói'),
                TextColumn::make('tong_tien')->label('Tổng tiền')->money('VND', locale: 'vi')
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
                TextColumn::make('phuong_thuc_thanh_toan')->label('Phương thức')->badge()
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
                TextColumn::make('so_tien_da_tra')->label('Đã trả')->money('VND', locale: 'vi')
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (TrangThaiDon $state): string => $state->label())
                    ->color(fn (TrangThaiDon $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('trang_thai_tam_giu')->label('Escrow')->badge()
                    ->formatStateUsing(fn (TrangThaiTamGiu $state): string => $state->label())
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false),
                TextColumn::make('created_at')->label('Ngày tạo')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(collect(TrangThaiDon::cases())
                    ->mapWithKeys(fn (TrangThaiDon $status): array => [$status->value => $status->label()])),
                SelectFilter::make('nguoi_giu_tre_id')->label('Người giữ trẻ')
                    ->relationship('nguoiGiuTre.nguoiDung', 'ho_ten')->searchable()->preload(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (DonDatLich $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'phuHuynh.nguoiDung',
            'nguoiGiuTre.nguoiDung',
            'treNho',
            'lichSuTrangThai.admin',
            'lichSuTrangThai.nguoiDung',
            'giaoDich',
            'nhatKy.nguoiDung',
            'danhGia',
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'view' => Pages\ViewBooking::route('/{record}'),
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
