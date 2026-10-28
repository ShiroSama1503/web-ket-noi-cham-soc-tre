<?php

namespace App\Filament\Resources\ApplicationUsers;

use App\Filament\Resources\ApplicationUsers\Pages\EditApplicationUser;
use App\Filament\Resources\ApplicationUsers\Pages\ListApplicationUsers;
use App\Filament\Resources\ApplicationUsers\Schemas\ApplicationUserForm;
use App\Filament\Resources\ApplicationUsers\Tables\ApplicationUsersTable;
use App\Models\ApplicationUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ApplicationUserResource extends Resource
{
    protected static ?string $model = ApplicationUser::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'ho_ten';

    protected static ?string $modelLabel = 'người dùng';

    protected static ?string $pluralModelLabel = 'người dùng';

    protected static ?string $navigationLabel = 'Quản lý người dùng';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản trị hệ thống';

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'MODERATOR'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return ApplicationUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApplicationUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplicationUsers::route('/'),
            'edit' => EditApplicationUser::route('/{record}/edit'),
        ];
    }
}
