<?php

namespace App\Filament\Resources\KycDocuments;

use App\Filament\Resources\KycDocuments\Pages\ListKycDocuments;
use App\Filament\Resources\KycDocuments\Tables\KycDocumentsTable;
use App\Models\KycDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KycDocumentResource extends Resource
{
    protected static ?string $model = KycDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $recordTitleAttribute = 'ten_giay_to';

    protected static ?string $modelLabel = 'giấy tờ xác minh';

    protected static ?string $pluralModelLabel = 'giấy tờ xác minh';

    protected static ?string $navigationLabel = 'Kiểm duyệt KYC';

    protected static string|\UnitEnum|null $navigationGroup = 'Kiểm duyệt';

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'MODERATOR'], true);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['caregiver.applicationUser']);
    }

    public static function getNavigationBadge(): ?string
    {
        $model = static::getModel();
        $count = $model::query()
            ->where('trang_thai_duyet', 'PENDING')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return KycDocumentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKycDocuments::route('/'),
        ];
    }
}
