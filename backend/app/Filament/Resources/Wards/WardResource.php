<?php

namespace App\Filament\Resources\Wards;

use App\Filament\Resources\Wards\Pages\CreateWard;
use App\Filament\Resources\Wards\Pages\EditWard;
use App\Filament\Resources\Wards\Pages\ListWards;
use App\Models\PhuongXa;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class WardResource extends Resource
{
    protected static ?string $model = PhuongXa::class;

    protected static ?string $recordTitleAttribute = 'ten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?string $navigationLabel = 'Phường / xã';

    protected static ?string $modelLabel = 'phường / xã';

    protected static ?string $pluralModelLabel = 'phường / xã';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tinh_thanh_id')
                ->label('Tỉnh / thành phố')
                ->relationship('tinhThanh', 'ten')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('ten')
                ->label('Tên phường / xã')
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
                TextColumn::make('tinhThanh.ten')->label('Tỉnh / thành phố')->searchable()->sortable(),
                TextColumn::make('ma_dinh_danh')->label('Mã')->searchable(),
                IconColumn::make('dang_hoat_dong')->label('Hoạt động')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (PhuongXa $record): bool => static::canDelete($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWards::route('/'),
            'create' => CreateWard::route('/create'),
            'edit' => EditWard::route('/{record}/edit'),
        ];
    }
}
