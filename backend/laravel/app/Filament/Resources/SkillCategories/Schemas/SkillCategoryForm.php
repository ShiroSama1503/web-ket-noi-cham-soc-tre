<?php

namespace App\Filament\Resources\SkillCategories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SkillCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                    ->label('Nhóm kỹ năng')
                    ->options([
                        'CHAM_SOC' => 'Chăm sóc',
                        'HOC_VAN' => 'Học vấn',
                        'NGOAI_NGU' => 'Ngoại ngữ',
                        'THE_THAO' => 'Thể thao',
                        'NANG_KHIEU' => 'Năng khiếu',
                        'KHAC' => 'Khác',
                    ])
                    ->required(),
                Textarea::make('mo_ta')
                    ->label('Mô tả')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),
                Toggle::make('dang_hoat_dong')
                    ->label('Đang hoạt động')
                    ->default(true)
                    ->required(),
            ]);
    }
}
