<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'tài khoản quản trị';

    protected static ?string $pluralModelLabel = 'tài khoản quản trị';

    protected static ?string $navigationLabel = 'Quản lý quản trị viên';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản trị hệ thống';

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN'], true);
    }

    public static function canCreate(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN'], true);
    }

    public static function canEdit($record): bool
    {
        $admin = auth()->user();

        if (! $admin instanceof User || (int) $admin->getKey() === (int) $record->getKey()) {
            return false;
        }

        if ($admin->role === 'SUPER_ADMIN') {
            return true;
        }

        return $admin->role === 'ADMIN' && $record->role !== 'SUPER_ADMIN';
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
