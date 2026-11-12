<?php

namespace App\Filament\Resources\KycDocuments;

use App\Enums\LoaiGiayTo;
use App\Enums\TrangThaiDuyet;
use App\Filament\Resources\KycDocuments\Pages\ListKycDocuments;
use App\Filament\Resources\KycDocuments\Pages\ViewKycDocument;
use App\Models\BangCapXacThuc;
use App\Models\User;
use App\Services\KycService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KycDocumentResource extends Resource
{
    protected static ?string $model = BangCapXacThuc::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Kiểm duyệt KYC';

    protected static ?string $modelLabel = 'giấy tờ KYC';

    protected static ?string $pluralModelLabel = 'giấy tờ KYC';

    protected static string|\UnitEnum|null $navigationGroup = 'Kiểm duyệt';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'nguoiGiuTre.nguoiDung',
            'nguoiGiuTre.tinhThanh',
            'nguoiGiuTre.phuongXa',
            'nguoiGiuTre.kyNang.danhMuc',
            'nguoiGiuTre.bangCap',
            'nguoiGiuTre.adminHuyXacMinh',
            'adminDuyet',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Giấy tờ xác minh')
                    ->schema([
                        ImageEntry::make('duong_dan_storage')
                            ->label('Ảnh giấy tờ đang xem')
                            ->state(fn (BangCapXacThuc $record): ?string => self::imageUrl($record))
                            ->imageHeight('auto')
                            ->extraImgAttributes(['style' => 'width:100%;max-height:440px;height:auto;object-fit:contain'])
                            ->visible(fn (BangCapXacThuc $record): bool => self::isImage($record)),
                        TextEntry::make('ten_giay_to')
                            ->label('Mở tệp gốc')
                            ->url(fn (BangCapXacThuc $record): string => app(KycService::class)->urlXemGiayTo($record, self::currentAdmin()), true),
                    ])
                    ->columns(2),
                Section::make('Thông tin ứng viên')
                    ->schema([
                        TextEntry::make('nguoiGiuTre.nguoiDung.ho_ten')->label('Họ tên'),
                        TextEntry::make('nguoiGiuTre.nguoiDung.email')->label('Email'),
                        TextEntry::make('nguoiGiuTre.nguoiDung.so_dien_thoai')->label('Số điện thoại'),
                        TextEntry::make('nguoiGiuTre.tinhThanh.ten')->label('Tỉnh/thành'),
                        TextEntry::make('nguoiGiuTre.phuongXa.ten')->label('Phường/xã'),
                        TextEntry::make('nguoiGiuTre.kinh_nghiem_nam')->label('Kinh nghiệm')->suffix(' năm'),
                        TextEntry::make('ky_nang')
                            ->label('Kỹ năng khai báo')
                            ->state(fn (BangCapXacThuc $record): string => $record->nguoiGiuTre->kyNang
                                ->map(fn ($skill): string => $skill->danhMuc->ten.' ('.$skill->muc_do->label().')')
                                ->implode(', '))
                            ->placeholder('Chưa khai báo'),
                        TextEntry::make('nguoiGiuTre.gioi_thieu')
                            ->label('Giới thiệu')
                            ->placeholder('Chưa có nội dung')
                            ->columnSpanFull(),
                        TextEntry::make('nguoiGiuTre.ly_do_huy_xac_minh')
                            ->label('Lý do hủy xác minh gần nhất')
                            ->visible(fn (BangCapXacThuc $record): bool => filled($record->nguoiGiuTre->ly_do_huy_xac_minh)),
                        TextEntry::make('nguoiGiuTre.adminHuyXacMinh.name')
                            ->label('Admin hủy xác minh')
                            ->visible(fn (BangCapXacThuc $record): bool => $record->nguoiGiuTre->admin_huy_xac_minh_id !== null),
                        TextEntry::make('nguoiGiuTre.thoi_diem_huy_xac_minh')
                            ->label('Thời điểm hủy xác minh')
                            ->dateTime('d/m/Y H:i')
                            ->visible(fn (BangCapXacThuc $record): bool => $record->nguoiGiuTre->thoi_diem_huy_xac_minh !== null),
                    ])
                    ->columns(2),
                Section::make('Toàn bộ giấy tờ của ứng viên')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('nguoiGiuTre.bangCap')
                            ->hiddenLabel()
                            ->table([
                                RepeatableEntry\TableColumn::make('Loại'),
                                RepeatableEntry\TableColumn::make('Tệp'),
                                RepeatableEntry\TableColumn::make('Trạng thái'),
                                RepeatableEntry\TableColumn::make('Ngày gửi'),
                            ])
                            ->schema([
                                TextEntry::make('loai_giay_to')
                                    ->label('Loại')
                                    ->formatStateUsing(fn (LoaiGiayTo $state): string => $state->label()),
                                TextEntry::make('ten_giay_to')
                                    ->label('Tệp')
                                    ->url(fn (BangCapXacThuc $record): string => app(KycService::class)->urlXemGiayTo($record, self::currentAdmin()), true),
                                TextEntry::make('trang_thai_duyet')
                                    ->label('Trạng thái')
                                    ->badge()
                                    ->formatStateUsing(fn (TrangThaiDuyet $state): string => $state->label())
                                    ->color(fn (TrangThaiDuyet $state): string => self::statusColor($state)),
                                TextEntry::make('created_at')
                                    ->label('Ngày gửi')
                                    ->dateTime('d/m/Y H:i'),
                            ])
                            ->columnSpanFull(),
                    ]),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('nguoiGiuTre.nguoiDung.ho_ten')
                    ->label('Người giữ trẻ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('loai_giay_to')
                    ->label('Loại giấy tờ')
                    ->badge()
                    ->formatStateUsing(fn (LoaiGiayTo $state): string => $state->label()),
                TextColumn::make('ten_giay_to')->label('Tên giấy tờ')->searchable(),
                TextColumn::make('trang_thai_duyet')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (TrangThaiDuyet $state): string => $state->label())
                    ->color(fn (TrangThaiDuyet $state): string => self::statusColor($state)),
                TextColumn::make('created_at')->label('Ngày gửi')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('thoi_diem_duyet')
                    ->label('Ngày xử lý')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa xử lý')
                    ->sortable(),
                TextColumn::make('adminDuyet.name')->label('Admin duyệt')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('trang_thai_duyet')
                    ->label('Trạng thái')
                    ->options(TrangThaiDuyet::class)
                    ->default(TrangThaiDuyet::PENDING->value),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Duyệt')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Xác nhận duyệt giấy tờ')
                    ->visible(fn (BangCapXacThuc $record): bool => $record->trang_thai_duyet === TrangThaiDuyet::PENDING)
                    ->action(fn (BangCapXacThuc $record) => app(KycService::class)->duyet($record, self::currentAdmin()))
                    ->successNotificationTitle('Đã duyệt giấy tờ'),
                Action::make('reject')
                    ->label('Từ chối')
                    ->color('danger')
                    ->modalHeading('Từ chối giấy tờ xác minh')
                    ->schema([
                        Textarea::make('ly_do_tu_choi')
                            ->label('Lý do từ chối')
                            ->required()
                            ->maxLength(KycService::LY_DO_TOI_DA)
                            ->helperText('Gợi ý: Bằng cấp chưa công chứng; CCCD mờ, không đọc được; Thông tin không khớp; Giấy tờ hết hạn.'),
                    ])
                    ->visible(fn (BangCapXacThuc $record): bool => $record->trang_thai_duyet === TrangThaiDuyet::PENDING)
                    ->action(fn (BangCapXacThuc $record, array $data) => app(KycService::class)
                        ->tuChoi($record, self::currentAdmin(), $data['ly_do_tu_choi']))
                    ->successNotificationTitle('Đã từ chối giấy tờ'),
                Action::make('review')
                    ->label('Xem hồ sơ')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (BangCapXacThuc $record): string => ViewKycDocument::getUrl(['record' => $record])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKycDocuments::route('/'),
            'view' => ViewKycDocument::route('/{record}'),
        ];
    }

    private static function currentAdmin(): User
    {
        $admin = auth()->user();

        abort_unless($admin instanceof User, 403);

        return $admin;
    }

    private static function isImage(BangCapXacThuc $record): bool
    {
        return in_array(strtolower(pathinfo($record->duong_dan_storage, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    private static function imageUrl(BangCapXacThuc $record): ?string
    {
        if (! self::isImage($record)) {
            return null;
        }

        return app(KycService::class)->urlXemGiayTo($record, self::currentAdmin());
    }

    private static function statusColor(TrangThaiDuyet $status): string
    {
        return match ($status) {
            TrangThaiDuyet::PENDING => 'warning',
            TrangThaiDuyet::APPROVED => 'success',
            TrangThaiDuyet::REJECTED => 'danger',
        };
    }
}
