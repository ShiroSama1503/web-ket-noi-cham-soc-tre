<?php

namespace App\Filament\Resources\SkillCategories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SkillCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ten')
                    ->label('Tên kỹ năng')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nhom_ky_nang')
                    ->label('Nhóm')
                    ->badge()
                    ->sortable(),
                TextColumn::make('ma_slug')
                    ->label('Slug')
                    ->searchable(),
                IconColumn::make('dang_hoat_dong')
                    ->label('Hoạt động')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('nhom_ky_nang')
                    ->label('Nhóm kỹ năng')
                    ->options([
                        'CHAM_SOC' => 'Chăm sóc',
                        'HOC_VAN' => 'Học vấn',
                        'NGOAI_NGU' => 'Ngoại ngữ',
                        'THE_THAO' => 'Thể thao',
                        'NANG_KHIEU' => 'Năng khiếu',
                        'KHAC' => 'Khác',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('ten');
    }
}
