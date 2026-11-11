<?php

namespace App\Filament\Resources\Users;

use App\Enums\VaiTroAdmin;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Tài khoản quản trị';

    protected static ?string $modelLabel = 'tài khoản quản trị';

    protected static ?string $pluralModelLabel = 'tài khoản quản trị';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Họ tên')
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            Select::make('role')
                ->label('Vai trò')
                ->options(self::roleOptions())
                ->required()
                ->disabled(fn (?Model $record): bool => $record instanceof User && auth()->user()?->is($record)),
            TextInput::make('password')
                ->label('Mật khẩu')
                ->password()
                ->revealable()
                ->minLength(12)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state)),
            Toggle::make('is_active')
                ->label('Tài khoản đang hoạt động')
                ->default(true)
                ->disabled(fn (?Model $record): bool => $record instanceof User && auth()->user()?->is($record)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Họ tên')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('role')
                    ->label('Vai trò')
                    ->badge()
                    ->formatStateUsing(fn (VaiTroAdmin $state): string => $state->label())
                    ->color(fn (VaiTroAdmin $state): string => match ($state) {
                        VaiTroAdmin::SUPER_ADMIN => 'danger',
                        VaiTroAdmin::ADMIN => 'primary',
                        VaiTroAdmin::MODERATOR => 'info',
                        VaiTroAdmin::FINANCE => 'success',
                    }),
                IconColumn::make('is_active')->label('Đang hoạt động')->boolean(),
                TextColumn::make('created_at')->label('Ngày tạo')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Vai trò')->options(self::roleOptions()),
                TernaryFilter::make('is_active')->label('Đang hoạt động'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    /** @return array<string, string> */
    private static function roleOptions(): array
    {
        return collect(VaiTroAdmin::cases())
            ->reject(fn (VaiTroAdmin $role): bool => $role === VaiTroAdmin::SUPER_ADMIN
                && ! auth()->user()?->laVaiTro(VaiTroAdmin::SUPER_ADMIN))
            ->mapWithKeys(fn (VaiTroAdmin $role): array => [$role->value => $role->label()])
            ->all();
    }
}
