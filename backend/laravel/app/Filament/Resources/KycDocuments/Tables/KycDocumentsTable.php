<?php

namespace App\Filament\Resources\KycDocuments\Tables;

use App\Models\KycDocument;
use App\Models\User;
use App\Services\KycReviewService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KycDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('caregiver.applicationUser.ho_ten')
                    ->label('Người giữ trẻ')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('loai_giay_to')
                    ->label('Loại giấy tờ')
                    ->badge()
                    ->sortable(),
                TextColumn::make('ten_giay_to')
                    ->label('Tên giấy tờ')
                    ->searchable(),
                TextColumn::make('trang_thai_duyet')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'APPROVED' => 'success',
                        'REJECTED' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('thoi_diem_duyet')
                    ->label('Ngày xử lý')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa xử lý'),
            ])
            ->filters([
                SelectFilter::make('trang_thai_duyet')
                    ->label('Trạng thái')
                    ->options([
                        'PENDING' => 'Chờ duyệt',
                        'APPROVED' => 'Đã duyệt',
                        'REJECTED' => 'Từ chối',
                    ])
                    ->default('PENDING'),
            ])
            ->recordActions([
                Action::make('viewDocument')
                    ->label('Xem tài liệu')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (KycDocument $record): string => Storage::disk(
                        app()->environment('local') && DB::connection()->getDriverName() === 'sqlite'
                            ? 'local'
                            : 'supabase',
                    )->temporaryUrl($record->duong_dan_storage, now()->addSeconds(60)))
                    ->openUrlInNewTab(),
                Action::make('approve')
                    ->label('Duyệt')
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->requiresConfirmation()
                    ->modalHeading('Xác nhận duyệt giấy tờ')
                    ->action(function (KycDocument $record): void {
                        $admin = auth()->user();

                        abort_unless($admin instanceof User, 403);

                        app(KycReviewService::class)->approve($record, $admin);
                    })
                    ->visible(fn (KycDocument $record): bool => $record->trang_thai_duyet === 'PENDING'),
                Action::make('reject')
                    ->label('Từ chối')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->schema([
                        Textarea::make('ly_do_tu_choi')
                            ->label('Lý do từ chối')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Từ chối giấy tờ xác minh')
                    ->action(function (KycDocument $record, array $data): void {
                        $admin = auth()->user();

                        abort_unless($admin instanceof User, 403);

                        app(KycReviewService::class)->reject(
                            $record,
                            $admin,
                            $data['ly_do_tu_choi'],
                        );
                    })
                    ->visible(fn (KycDocument $record): bool => $record->trang_thai_duyet === 'PENDING'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
