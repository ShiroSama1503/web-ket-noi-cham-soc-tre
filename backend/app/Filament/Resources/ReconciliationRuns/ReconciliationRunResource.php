<?php

namespace App\Filament\Resources\ReconciliationRuns;

use App\Filament\Resources\ReconciliationRuns\Pages\ListReconciliationRuns;
use App\Models\KetQuaDoiSoat;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ReconciliationRunResource extends Resource
{
    protected static ?string $model = KetQuaDoiSoat::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Tài chính';

    protected static ?string $navigationLabel = 'Lịch sử đối soát';

    protected static ?string $modelLabel = 'lần đối soát';

    protected static ?string $pluralModelLabel = 'lịch sử đối soát';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('thoi_diem')->label('Thời điểm')->dateTime('d/m/Y H:i')->sortable(),
            IconColumn::make('khop')->label('Kết quả')->boolean(),
            TextColumn::make('so_lech')->label('Số điểm lệch')->numeric(),
            TextColumn::make('tien_dang_tam_giu')->label('Tiền đang giữ')->money('VND', locale: 'vi'),
            TextColumn::make('chi_tiet')
                ->label('Chi tiết')
                ->formatStateUsing(fn (?array $state): string => $state ? implode(' · ', array_slice($state, 0, 5)) : '—')
                ->wrap(),
        ])->defaultSort('thoi_diem', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->orderByDesc('thoi_diem');
    }

    public static function getPages(): array
    {
        return ['index' => ListReconciliationRuns::route('/')];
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
