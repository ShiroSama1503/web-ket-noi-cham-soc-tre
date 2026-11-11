<?php

namespace App\Filament\Resources\PaymentSettings;

use App\Filament\Resources\PaymentSettings\Pages\EditPaymentSettings;
use App\Filament\Resources\PaymentSettings\Pages\ListPaymentSettings;
use App\Models\CaiDatThanhToan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PaymentSettingsResource extends Resource
{
    protected static ?string $model = CaiDatThanhToan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|UnitEnum|null $navigationGroup = 'Tài chính';

    protected static ?string $navigationLabel = 'Cài đặt phí';

    protected static ?string $modelLabel = 'cài đặt thanh toán';

    protected static ?string $pluralModelLabel = 'cài đặt thanh toán';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('ty_le_coc')
                ->label('Tỷ lệ đặt cọc')
                ->numeric()
                ->step('0.01')
                ->minValue(20)
                ->maxValue(30)
                ->suffix('%')
                ->required(),
            TextInput::make('ty_le_phi_nen_tang')
                ->label('Phí nền tảng')
                ->numeric()
                ->step('0.01')
                ->minValue(10)
                ->maxValue(15)
                ->suffix('%')
                ->required(),
            TextInput::make('gio_mien_phi_huy')
                ->label('Số giờ trước giờ hẹn được hủy miễn phí')
                ->integer()
                ->minValue(2)
                ->maxValue(168)
                ->required(),
            TextInput::make('gio_huy_muon')
                ->label('Mốc bắt đầu tính phí hủy sát giờ')
                ->integer()
                ->minValue(1)
                ->maxValue(24)
                ->lt('gio_mien_phi_huy')
                ->required(),
            TextInput::make('gio_khieu_nai')
                ->label('Thời gian khiếu nại sau khi kết thúc ca (giờ)')
                ->integer()
                ->minValue(1)
                ->maxValue(168)
                ->required(),
            TextInput::make('ty_le_phi_huy_muon')
                ->label('Phí hủy muộn')
                ->numeric()
                ->step('0.01')
                ->minValue(0)
                ->maxValue(100)
                ->suffix('%')
                ->required(),
            TextInput::make('ty_le_phi_huy_sat_gio')
                ->label('Phí hủy sát giờ')
                ->numeric()
                ->step('0.01')
                ->minValue(0)
                ->gte('ty_le_phi_huy_muon')
                ->maxValue(100)
                ->suffix('%')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ty_le_coc')->label('Đặt cọc')->suffix('%'),
                TextColumn::make('ty_le_phi_nen_tang')->label('Phí nền tảng')->suffix('%'),
                TextColumn::make('gio_mien_phi_huy')->label('Miễn phí trước (giờ)'),
                TextColumn::make('gio_huy_muon')->label('Mốc hủy muộn (giờ)'),
                TextColumn::make('gio_khieu_nai')->label('Thời gian khiếu nại (giờ)'),
                TextColumn::make('ty_le_phi_huy_muon')->label('Phí hủy muộn')->suffix('%'),
                TextColumn::make('ty_le_phi_huy_sat_gio')->label('Phí hủy sát giờ')->suffix('%'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereKey(1);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentSettings::route('/'),
            'edit' => EditPaymentSettings::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', static::getModel()) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('update', $record) ?? false;
    }
}
