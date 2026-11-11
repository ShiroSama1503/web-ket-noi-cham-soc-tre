<?php

namespace App\Filament\Resources\Reviews;

use App\Enums\QuyenAdmin;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\DanhGiaPhanHoi;
use App\Models\User;
use App\Services\ReviewModerationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReviewResource extends Resource
{
    protected static ?string $model = DanhGiaPhanHoi::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Đánh giá';

    protected static ?string $modelLabel = 'đánh giá';

    protected static ?string $pluralModelLabel = 'đánh giá';

    protected static string|\UnitEnum|null $navigationGroup = 'Đơn và vận hành';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract')
                    ->label('Hợp đồng')
                    ->state(fn (DanhGiaPhanHoi $record): string => $record->lich_dinh_ky_id
                            ? 'DK '.$record->lich_dinh_ky_id
                            : '#'.$record->don_dat_lich_id),
                TextColumn::make('nguoiDanhGia.ho_ten')->label('Phụ huynh')->searchable(),
                TextColumn::make('nguoiDuocDanhGia.ho_ten')->label('Người giữ trẻ')->searchable(),
                TextColumn::make('diem_tong')->label('Điểm tổng')->badge()->formatStateUsing(fn ($state): string => $state.'/5'),
                TextColumn::make('criteria')
                    ->label('Tiêu chí (an toàn / chuyên môn / thái độ)')
                    ->state(fn (DanhGiaPhanHoi $record): string => $record->diem_an_toan.' / '.$record->diem_chuyen_mon.' / '.$record->diem_thai_do),
                TextColumn::make('nhan_xet')->label('Nhận xét')->limit(80)->wrap(),
                TextColumn::make('bi_an')->label('Hiển thị')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Đã ẩn' : 'Đang hiển thị')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                TextColumn::make('created_at')->label('Ngày đánh giá')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                Filter::make('duoi_3_sao')
                    ->label('Dưới 3 sao')
                    ->query(fn (Builder $query): Builder => $query->where('diem_tong', '<', 3)),
                TernaryFilter::make('bi_an')->label('Trạng thái hiển thị'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('hide')
                    ->label('Ẩn đánh giá')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('ly_do_an')->label('Lý do ẩn')->required()->maxLength(2000),
                    ])
                    ->visible(fn (DanhGiaPhanHoi $record): bool => ! $record->bi_an
                        && (auth()->user()?->coQuyen(QuyenAdmin::AN_DANH_GIA) ?? false))
                    ->action(function (DanhGiaPhanHoi $record, array $data): void {
                        $admin = auth()->user();
                        abort_unless($admin instanceof User, 403);
                        app(ReviewModerationService::class)->an($record, $admin, $data['ly_do_an']);
                        Notification::make()->success()->title('Đã ẩn đánh giá')->send();
                    }),
                Action::make('show')
                    ->label('Hiện lại')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (DanhGiaPhanHoi $record): bool => $record->bi_an
                        && (auth()->user()?->coQuyen(QuyenAdmin::AN_DANH_GIA) ?? false))
                    ->action(function (DanhGiaPhanHoi $record): void {
                        $admin = auth()->user();
                        abort_unless($admin instanceof User, 403);
                        app(ReviewModerationService::class)->hien($record, $admin);
                        Notification::make()->success()->title('Đã hiện lại đánh giá')->send();
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'nguoiDanhGia',
            'nguoiDuocDanhGia',
            'donDatLich',
            'lichDinhKy',
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListReviews::route('/')];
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
