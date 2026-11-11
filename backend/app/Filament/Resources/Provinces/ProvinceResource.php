<?php

namespace App\Filament\Resources\Provinces;

use App\Filament\Resources\Provinces\Pages\CreateProvince;
use App\Filament\Resources\Provinces\Pages\EditProvince;
use App\Filament\Resources\Provinces\Pages\ListProvinces;
use App\Models\TinhThanh;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProvinceResource extends Resource
{
    protected static ?string $model = TinhThanh::class;

    protected static ?string $recordTitleAttribute = 'ten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?string $navigationLabel = 'Tỉnh / thành phố';

    protected static ?string $modelLabel = 'tỉnh / thành phố';

    protected static ?string $pluralModelLabel = 'tỉnh / thành phố';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ten')
                ->label('Tên tỉnh / thành phố')
                ->required()
                ->maxLength(150),
            TextInput::make('ma_dinh_danh')
                ->label('Mã định danh')
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            Toggle::make('dang_hoat_dong')->label('Đang hoạt động')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ten')->label('Tên')->searchable()->sortable(),
                TextColumn::make('ma_dinh_danh')->label('Mã')->searchable(),
                TextColumn::make('phuong_xa_count')->counts('phuongXa')->label('Phường / xã'),
                IconColumn::make('dang_hoat_dong')->label('Hoạt động')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (TinhThanh $record): bool => static::canDelete($record)),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('phuongXa');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProvinces::route('/'),
            'create' => CreateProvince::route('/create'),
            'edit' => EditProvince::route('/{record}/edit'),
        ];
    }
}
