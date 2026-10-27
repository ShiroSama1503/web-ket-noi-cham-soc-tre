<?php

namespace App\Filament\Resources\SkillCategories;

use App\Filament\Resources\SkillCategories\Pages\CreateSkillCategory;
use App\Filament\Resources\SkillCategories\Pages\EditSkillCategory;
use App\Filament\Resources\SkillCategories\Pages\ListSkillCategories;
use App\Filament\Resources\SkillCategories\Schemas\SkillCategoryForm;
use App\Filament\Resources\SkillCategories\Tables\SkillCategoriesTable;
use App\Models\SkillCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SkillCategoryResource extends Resource
{
    protected static ?string $model = SkillCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'ten';

    protected static ?string $modelLabel = 'danh mục kỹ năng';

    protected static ?string $pluralModelLabel = 'danh mục kỹ năng';

    protected static ?string $navigationLabel = 'Danh mục kỹ năng';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản lý nội dung';

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'MODERATOR'], true);
    }

    public static function canCreate(): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'MODERATOR'], true);
    }

    public static function canEdit($record): bool
    {
        return in_array(auth()->user()?->role, ['SUPER_ADMIN', 'ADMIN', 'MODERATOR'], true);
    }

    public static function form(Schema $schema): Schema
    {
        return SkillCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSkillCategories::route('/'),
            'create' => CreateSkillCategory::route('/create'),
            'edit' => EditSkillCategory::route('/{record}/edit'),
        ];
    }
}
