<?php

namespace App\Filament\Resources\SkillCategories;

use App\Enums\NhomKyNang;
use App\Enums\QuyenAdmin;
use App\Models\DanhMucKyNang;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SkillCategoryResource extends Resource
{
    protected static ?string $model = DanhMucKyNang::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Danh mục kỹ năng';

    protected static ?string $modelLabel = 'danh mục kỹ năng';

    protected static ?string $pluralModelLabel = 'danh mục kỹ năng';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản lý nội dung';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ten')
                ->label('Tên kỹ năng')
                ->required()
                ->maxLength(150)
                ->unique(ignoreRecord: true),
            TextInput::make('ma_slug')
                ->label('Slug')
                ->maxLength(180)
                ->unique(ignoreRecord: true)
                ->helperText('Tự tạo từ tên kỹ năng nếu để trống.'),
            Select::make('nhom_ky_nang')
                ->label('Nhóm')
                ->options(self::groupOptions())
                ->required(),
            Select::make('bieu_tuong')
                ->label('Biểu tượng (Lucide)')
                ->options(self::iconOptions())
                ->searchable()
                ->helperText('Lưu tên icon Lucide để ứng dụng hiển thị đồng nhất.'),
            Textarea::make('mo_ta')
                ->label('Mô tả')
                ->maxLength(5000)
                ->rows(4),
            Toggle::make('dang_hoat_dong')
                ->label('Đang hoạt động')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ten')->label('Tên kỹ năng')->searchable()->sortable(),
                TextColumn::make('nhom_ky_nang')
                    ->label('Nhóm')
                    ->badge()
                    ->formatStateUsing(fn (NhomKyNang $state): string => $state->label()),
                TextColumn::make('bieu_tuong')->label('Biểu tượng (Lucide)')->badge(),
                TextColumn::make('ky_nang_nguoi_giu_tre_count')
                    ->label('Người giữ trẻ đang dùng')
                    ->counts('kyNangNguoiGiuTre')
                    ->sortable(),
                IconColumn::make('dang_hoat_dong')->label('Hiển thị trên bộ lọc')->boolean(),
            ])
            ->filters([
                SelectFilter::make('nhom_ky_nang')
                    ->label('Nhóm')
                    ->options(self::groupOptions()),
                TernaryFilter::make('dang_hoat_dong')->label('Đang hoạt động'),
            ])
            ->recordActions([
                Action::make('toggleActive')
                    ->label(fn (DanhMucKyNang $record): string => $record->dang_hoat_dong ? 'Tắt danh mục' : 'Bật danh mục')
                    ->color(fn (DanhMucKyNang $record): string => $record->dang_hoat_dong ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (DanhMucKyNang $record): string => $record->dang_hoat_dong ? 'Tắt danh mục kỹ năng' : 'Bật danh mục kỹ năng')
                    ->modalDescription(function (DanhMucKyNang $record): string {
                        if (! $record->dang_hoat_dong) {
                            return 'Danh mục sẽ xuất hiện trở lại trên bộ lọc và hồ sơ công khai.';
                        }

                        $count = $record->kyNangNguoiGiuTre()->count();

                        return "Có {$count} người giữ trẻ đang dùng kỹ năng này. Kỹ năng sẽ ẩn khỏi bộ lọc và hồ sơ công khai.";
                    })
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG) ?? false)
                    ->action(fn (DanhMucKyNang $record) => $record->update([
                        'dang_hoat_dong' => ! $record->dang_hoat_dong,
                    ])),
                EditAction::make()
                    ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG) ?? false),
                DeleteAction::make()
                    ->visible(fn (DanhMucKyNang $record): bool => ! $record->kyNangNguoiGiuTre()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSkillCategories::route('/'),
            'create' => Pages\CreateSkillCategory::route('/create'),
            'edit' => Pages\EditSkillCategory::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', static::getModel()) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create', static::getModel()) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('update', $record) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete', $record) ?? false;
    }

    /** @return array<string, string> */
    private static function groupOptions(): array
    {
        return collect(NhomKyNang::cases())
            ->mapWithKeys(fn (NhomKyNang $group): array => [$group->value => $group->label()])
            ->all();
    }

    /** @return array<string, string> */
    private static function iconOptions(): array
    {
        return [
            'baby' => 'Em bé (baby)',
            'heart-handshake' => 'Chăm sóc (heart-handshake)',
            'calculator' => 'Toán học (calculator)',
            'book-open' => 'Sách (book-open)',
            'languages' => 'Ngoại ngữ (languages)',
            'waves' => 'Bơi lội (waves)',
            'swords' => 'Võ thuật (swords)',
            'music' => 'Âm nhạc (music)',
            'palette' => 'Mỹ thuật (palette)',
            'heart-pulse' => 'Sơ cứu (heart-pulse)',
            'star' => 'Năng khiếu (star)',
            'sparkles' => 'Khác (sparkles)',
        ];
    }
}
