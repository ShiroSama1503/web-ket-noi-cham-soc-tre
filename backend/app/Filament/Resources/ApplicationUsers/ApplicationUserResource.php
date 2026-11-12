<?php

namespace App\Filament\Resources\ApplicationUsers;

use App\Enums\TrangThaiKyc;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApplicationUserResource extends Resource
{
    protected static ?string $model = NguoiDung::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Người dùng ứng dụng';

    protected static ?string $modelLabel = 'người dùng ứng dụng';

    protected static ?string $pluralModelLabel = 'người dùng ứng dụng';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản lý người dùng';

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tài khoản')
                ->columns(2)
                ->schema([
                    TextEntry::make('ho_ten')->label('Họ tên'),
                    TextEntry::make('email')->label('Email'),
                    TextEntry::make('so_dien_thoai')->label('Số điện thoại')->placeholder('Chưa cập nhật'),
                    TextEntry::make('vai_tro')
                        ->label('Vai trò')
                        ->formatStateUsing(fn (VaiTro $state): string => $state->label()),
                    TextEntry::make('trang_thai')
                        ->label('Trạng thái tài khoản')
                        ->badge()
                        ->formatStateUsing(fn (TrangThaiTaiKhoan $state): string => $state->label()),
                    TextEntry::make('ly_do_khoa')->label('Lý do khóa')->placeholder('Không có'),
                    TextEntry::make('created_at')->label('Ngày tham gia')->dateTime('d/m/Y H:i'),
                    TextEntry::make('lan_dang_nhap_cuoi')->label('Đăng nhập gần nhất')->dateTime('d/m/Y H:i')->placeholder('Chưa đăng nhập'),
                ]),
            Section::make('Thông tin phụ huynh')
                ->visible(fn (NguoiDung $record): bool => $record->vai_tro === VaiTro::PHU_HUYNH)
                ->columns(2)
                ->schema([
                    TextEntry::make('phuHuynh.diaChi')
                        ->label('Địa chỉ')
                        ->state(fn (NguoiDung $record): string => collect([
                            $record->phuHuynh?->dia_chi_chi_tiet,
                            $record->phuHuynh?->phuongXa?->ten,
                            $record->phuHuynh?->tinhThanh?->ten,
                        ])->filter()->implode(', '))
                        ->placeholder('Chưa cập nhật'),
                    TextEntry::make('phuHuynh.tre_nho_count')
                        ->label('Số hồ sơ trẻ')
                        ->state(fn (NguoiDung $record): int => $record->phuHuynh?->treNho()->count() ?? 0),
                ]),
            Section::make('Hồ sơ người giữ trẻ')
                ->visible(fn (NguoiDung $record): bool => $record->vai_tro === VaiTro::NGUOI_GIU_TRE)
                ->columns(2)
                ->schema([
                    TextEntry::make('nguoiGiuTre.khu_vuc')
                        ->label('Khu vực')
                        ->state(fn (NguoiDung $record): string => collect([
                            $record->nguoiGiuTre?->phuongXa?->ten,
                            $record->nguoiGiuTre?->tinhThanh?->ten,
                        ])->filter()->implode(', '))
                        ->placeholder('Chưa cập nhật'),
                    TextEntry::make('nguoiGiuTre.kinh_nghiem_nam')->label('Kinh nghiệm')->suffix(' năm'),
                    TextEntry::make('nguoiGiuTre.trang_thai_kyc')
                        ->label('Trạng thái KYC')
                        ->badge()
                        ->formatStateUsing(fn (?TrangThaiKyc $state): string => $state?->label() ?? '—'),
                    TextEntry::make('nguoiGiuTre.diem_danh_gia_tb')
                        ->label('Điểm đánh giá')
                        ->formatStateUsing(fn ($state, NguoiDung $record): string => number_format((float) $state, 2).' / 5 ('.$record->nguoiGiuTre?->so_luot_danh_gia.' lượt)'),
                    TextEntry::make('nguoiGiuTre.gioi_thieu')
                        ->label('Giới thiệu')
                        ->columnSpanFull()
                        ->placeholder('Chưa có nội dung'),
                    TextEntry::make('nguoiGiuTre.ky_nang_tom_tat')
                        ->label('Kỹ năng')
                        ->state(fn (NguoiDung $record): string => $record->nguoiGiuTre?->kyNang
                            ->map(fn ($skill): string => $skill->danhMuc?->ten ?? '')
                            ->filter()
                            ->implode(', ') ?? '')
                        ->placeholder('Chưa khai báo'),
                    TextEntry::make('nguoiGiuTre.bang_gia_tom_tat')
                        ->label('Bảng giá')
                        ->state(fn (NguoiDung $record): string => $record->nguoiGiuTre?->bangGia
                            ->map(fn ($price): string => $price->ten_goi_dich_vu.' — '.number_format($price->don_gia).' ₫/'.$price->don_vi_tinh->label())
                            ->implode("\n") ?? '')
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có bảng giá'),
                    TextEntry::make('nguoiGiuTre.lich_lam_viec_tom_tat')
                        ->label('Thời gian làm việc')
                        ->state(fn (NguoiDung $record): string => $record->nguoiGiuTre?->lichLamViec
                            ->map(fn ($slot): string => 'Thứ '.$slot->thu_trong_tuan.': '.substr($slot->gio_bat_dau, 0, 5).'–'.substr($slot->gio_ket_thuc, 0, 5))
                            ->implode("\n") ?? '')
                        ->listWithLineBreaks()
                        ->placeholder('Chưa khai báo'),
                ]),
            Section::make('Đơn gần đây')
                ->schema([
                    TextEntry::make('don_gan_day')
                        ->hiddenLabel()
                        ->state(fn (NguoiDung $record): array => ($record->vai_tro === VaiTro::PHU_HUYNH
                            ? $record->phuHuynh?->donDatLich
                            : $record->nguoiGiuTre?->donDatLich)
                            ?->take(5)
                            ->map(fn ($booking): string => '#'.$booking->id.' · '.$booking->trang_thai->label().' · '.($booking->thoi_gian_bat_dau ? BusinessTime::toLocal($booking->thoi_gian_bat_dau)->format('d/m/Y H:i') : ''))
                            ->all() ?? [])
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có đơn'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ho_ten')->label('Họ tên')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('so_dien_thoai')->label('Số điện thoại')->toggleable(),
                TextColumn::make('vai_tro')->label('Vai trò')->badge()->formatStateUsing(fn (VaiTro $state): string => $state->label()),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái tài khoản')
                    ->badge()
                    ->formatStateUsing(fn (TrangThaiTaiKhoan $state): string => $state->label())
                    ->color(fn (TrangThaiTaiKhoan $state): string => match ($state) {
                        TrangThaiTaiKhoan::ACTIVE => 'success',
                        TrangThaiTaiKhoan::SUSPENDED => 'danger',
                        TrangThaiTaiKhoan::INACTIVE => 'gray',
                    }),
                TextColumn::make('nguoiGiuTre.trang_thai_kyc')
                    ->label('Trạng thái KYC')
                    ->badge()
                    ->placeholder('—')
                    ->formatStateUsing(fn (?TrangThaiKyc $state): string => $state?->label() ?? '—'),
                TextColumn::make('created_at')->label('Ngày tham gia')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('vai_tro')->label('Vai trò')->options([
                    VaiTro::PHU_HUYNH->value => VaiTro::PHU_HUYNH->label(),
                    VaiTro::NGUOI_GIU_TRE->value => VaiTro::NGUOI_GIU_TRE->label(),
                ]),
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(collect(TrangThaiTaiKhoan::cases())
                    ->mapWithKeys(fn (TrangThaiTaiKhoan $status): array => [$status->value => $status->label()])),
                SelectFilter::make('nguoiGiuTre.trang_thai_kyc')
                    ->label('Trạng thái KYC')
                    ->options(collect(TrangThaiKyc::cases())
                        ->mapWithKeys(fn (TrangThaiKyc $status): array => [$status->value => $status->label()])),
            ])
            ->recordUrl(fn (NguoiDung $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'nguoiGiuTre.tinhThanh',
                'nguoiGiuTre.phuongXa',
                'nguoiGiuTre.kyNang.danhMuc',
                'nguoiGiuTre.bangGia',
                'nguoiGiuTre.lichLamViec',
                'nguoiGiuTre.donDatLich' => fn (HasMany $query) => $query->latest()->limit(5),
                'phuHuynh.tinhThanh',
                'phuHuynh.phuongXa',
                'phuHuynh.donDatLich' => fn (HasMany $query) => $query->latest()->limit(5),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApplicationUsers::route('/'),
            'view' => Pages\ViewApplicationUser::route('/{record}'),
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
