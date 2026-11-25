<?php

namespace App\Filament\Resources\Disputes\Pages;

use App\Enums\KetQuaKhieuNai;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiKhieuNai;
use App\Filament\Resources\Disputes\DisputeResource;
use App\Models\CuocTroChuyen;
use App\Models\KhieuNai;
use App\Models\User;
use App\Services\BusinessTime;
use App\Services\DisputeService;
use App\Services\NotificationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Log;

class ViewDispute extends ViewRecord
{
    protected static string $resource = DisputeResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin khiếu nại')
                ->columns(2)
                ->schema([
                    TextEntry::make('id')->label('Mã khiếu nại')->prefix('#'),
                    TextEntry::make('don_dat_lich_id')->label('Đơn')->prefix('#'),
                    TextEntry::make('loai')->label('Loại')->badge()->formatStateUsing(fn ($state): string => $state->label()),
                    TextEntry::make('trang_thai')->label('Trạng thái')->badge()->formatStateUsing(fn (TrangThaiKhieuNai $state): string => $state->label()),
                    TextEntry::make('nguoiTao.ho_ten')->label('Người tạo'),
                    TextEntry::make('ben_kia')->label('Bên kia')
                        ->state(fn (KhieuNai $record): string => $record->nguoiTao->id === $record->donDatLich->phuHuynh->nguoi_dung_id
                            ? $record->donDatLich->nguoiGiuTre->nguoiDung->ho_ten
                            : $record->donDatLich->phuHuynh->nguoiDung->ho_ten),
                    TextEntry::make('mo_ta')->label('Mô tả')->columnSpanFull(),
                    TextEntry::make('phan_hoi_ben_kia')->label('Phản hồi bên kia')->columnSpanFull()->placeholder('Chưa có phản hồi'),
                    TextEntry::make('adminXuLy.name')->label('Admin xử lý')->placeholder('Chưa được nhận xử lý'),
                    TextEntry::make('created_at')->label('Thời điểm mở')->dateTime('d/m/Y H:i'),
                ]),
            Section::make('Minh chứng')
                ->schema([
                    RepeatableEntry::make('signed_evidence')
                        ->hiddenLabel()
                        ->state(fn (KhieuNai $record): array => app(DisputeService::class)->urlAnh($record))
                        ->schema([
                            TextEntry::make('ben')->label('Bên gửi'),
                            TextEntry::make('url')->label('Mở ảnh minh chứng')
                                ->url(fn (string $state): string => $state, shouldOpenInNewTab: true),
                        ])
                        ->placeholder('Không có ảnh minh chứng'),
                ]),
            Section::make('Tiền của đơn')
                ->visible(fn (): bool => auth()->user()?->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH) ?? false)
                ->columns(3)
                ->schema([
                    TextEntry::make('donDatLich.tong_tien')->label('Tổng tiền')->money('VND', locale: 'vi'),
                    TextEntry::make('donDatLich.so_tien_da_tra')->label('Đã thanh toán')->money('VND', locale: 'vi'),
                    TextEntry::make('donDatLich.phi_nen_tang')->label('Phí nền tảng')->money('VND', locale: 'vi'),
                    TextEntry::make('giao_dich')
                        ->label('Giao dịch liên quan')
                        ->state(fn (KhieuNai $record): array => $record->donDatLich->giaoDich
                            ->map(fn ($transaction): string => $transaction->loai_giao_dich->label().' · '
                                .number_format($transaction->so_tien).' ₫ · '.$transaction->trang_thai->label())
                            ->all())
                        ->listWithLineBreaks()
                        ->columnSpanFull(),
                ]),
            Section::make('Nhật ký ca')
                ->schema([
                    TextEntry::make('nhat_ky')
                        ->hiddenLabel()
                        ->state(fn (KhieuNai $record): array => $record->donDatLich->nhatKy
                            ->map(fn ($entry): string => ($entry->thoi_diem ? BusinessTime::toLocal($entry->thoi_diem)->format('d/m/Y H:i') : '').' · '.$entry->nguoiDung?->ho_ten.': '.$entry->noi_dung)
                            ->all())
                        ->listWithLineBreaks()
                        ->placeholder('Chưa có nhật ký'),
                ]),
            Section::make('Lịch sử trạng thái đơn')
                ->schema([
                    TextEntry::make('lich_su')
                        ->hiddenLabel()
                        ->state(fn (KhieuNai $record): array => $record->donDatLich->lichSuTrangThai
                            ->map(fn ($history): string => ($history->trang_thai_cu?->label() ?? '—').' → '.$history->trang_thai_moi->label()
                                .' · '.($history->admin?->name ?? $history->nguoiDung?->ho_ten ?? 'Hệ thống')
                                .' · '.($history->created_at ? BusinessTime::toLocal($history->created_at)->format('d/m/Y H:i') : ''))
                            ->all())
                        ->listWithLineBreaks(),
                ]),
            Section::make('Tin nhắn trong thời gian ca')
                ->schema([
                    TextEntry::make('tin_nhan')
                        ->hiddenLabel()
                        ->state(fn (KhieuNai $record): array => CuocTroChuyen::query()
                            ->where('don_dat_lich_id', $record->don_dat_lich_id)
                            ->with(['tinNhan' => fn ($query) => $query
                                ->whereBetween('created_at', [
                                    $record->donDatLich->thoi_gian_bat_dau,
                                    $record->donDatLich->thoi_gian_ket_thuc,
                                ])
                                ->with('nguoiGui')
                                ->oldest('created_at')])
                            ->first()
                            ?->tinNhan
                            ->map(fn ($message): string => ($message->created_at ? BusinessTime::toLocal($message->created_at)->format('d/m/Y H:i') : '').' · '.$message->nguoiGui?->ho_ten.': '.$message->noi_dung)
                            ->all() ?? [])
                        ->listWithLineBreaks()
                        ->placeholder('Không có tin nhắn trong khoảng thời gian ca'),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        return [
            Action::make('take')
                ->label('Nhận xử lý')
                ->requiresConfirmation()
                ->visible(fn (): bool => self::canDecide() && $record->trang_thai === TrangThaiKhieuNai::MO)
                ->action(function () use ($record): void {
                    $admin = self::currentAdmin();
                    app(DisputeService::class)->nhanXuLy($record, $admin);
                    self::logAction($admin, $record, 'nhan_xu_ly_khieu_nai');
                    Notification::make()->success()->title('Đã nhận xử lý khiếu nại')->send();
                    $this->lamMoiBanGhi();
                }),
            Action::make('requestInformation')
                ->label('Yêu cầu bổ sung thông tin')
                ->schema([
                    Select::make('ben_nhan')
                        ->label('Gửi yêu cầu cho')
                        ->options([
                            'phu_huynh' => 'Phụ huynh',
                            'nguoi_giu_tre' => 'Người giữ trẻ',
                        ])
                        ->required(),
                    Textarea::make('noi_dung')->label('Nội dung yêu cầu')->required()->maxLength(2000),
                ])
                ->visible(fn (): bool => self::canDecide() && $record->trang_thai !== TrangThaiKhieuNai::DA_GIAI_QUYET)
                ->action(function (array $data) use ($record): void {
                    $admin = self::currentAdmin();
                    $booking = $record->donDatLich;
                    $receiverId = $data['ben_nhan'] === 'phu_huynh'
                        ? $booking->phuHuynh->nguoi_dung_id
                        : $booking->nguoiGiuTre->nguoi_dung_id;
                    app(NotificationService::class)->gui(
                        $receiverId,
                        'KHIEU_NAI_MOI',
                        "Yêu cầu bổ sung thông tin cho khiếu nại #{$record->id}",
                        $data['noi_dung'],
                        $booking->id,
                    );
                    self::logAction($admin, $record, 'yeu_cau_bo_sung_thong_tin');
                    Notification::make()->success()->title('Đã gửi yêu cầu bổ sung thông tin')->send();
                }),
            Action::make('resolve')
                ->label('Quyết định khiếu nại')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận quyết định khiếu nại')
                ->schema([
                    Select::make('ket_qua')
                        ->label('Kết quả')
                        ->options(collect(KetQuaKhieuNai::cases())
                            ->mapWithKeys(fn (KetQuaKhieuNai $result): array => [$result->value => $result->label()]))
                        ->live() // ô số tiền hoàn ẩn/hiện theo lựa chọn này
                        ->required(),
                    TextInput::make('so_tien_hoan')
                        ->label('Số tiền hoàn cho phụ huynh (₫)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(max(1, $record->donDatLich->tong_tien - 1))
                        ->required(fn (Get $get): bool => $get('ket_qua') === KetQuaKhieuNai::GIAI_NGAN_MOT_PHAN->value)
                        ->visible(fn (Get $get): bool => $get('ket_qua') === KetQuaKhieuNai::GIAI_NGAN_MOT_PHAN->value),
                    Textarea::make('ly_do')->label('Lý do quyết định')->required()->maxLength(2000),
                ])
                ->visible(fn (): bool => self::canDecide()
                    && $record->trang_thai !== TrangThaiKhieuNai::DA_GIAI_QUYET
                    && $record->donDatLich->trang_thai === TrangThaiDon::DISPUTED)
                ->action(function (array $data) use ($record): void {
                    $admin = self::currentAdmin();
                    $result = KetQuaKhieuNai::from($data['ket_qua']);
                    app(DisputeService::class)->quyetDinh($record, $admin, $result, $data['ly_do'], (int) ($data['so_tien_hoan'] ?? 0));
                    self::logAction($admin, $record, 'quyet_dinh_khieu_nai');
                    Notification::make()->success()->title('Đã xử lý khiếu nại và tiền của đơn')->send();
                    $this->lamMoiBanGhi();
                }),
            Action::make('close')
                ->label('Đóng khiếu nại')
                ->requiresConfirmation()
                ->schema([
                    Textarea::make('ly_do')->label('Lý do đóng')->required()->maxLength(2000),
                ])
                ->visible(fn (): bool => self::canDecide()
                    && $record->trang_thai !== TrangThaiKhieuNai::DA_GIAI_QUYET
                    && $record->donDatLich->trang_thai !== TrangThaiDon::DISPUTED)
                ->action(function (array $data) use ($record): void {
                    $admin = self::currentAdmin();
                    app(DisputeService::class)->dong($record, $admin, $data['ly_do']);
                    self::logAction($admin, $record, 'dong_khieu_nai');
                    Notification::make()->success()->title('Đã đóng khiếu nại')->send();
                    $this->lamMoiBanGhi();
                }),
        ];
    }

    /** refresh() chỉ nạp lại quan hệ cấp đầu, nên nạp lại cả quan hệ lồng nhau để không phát sinh N+1. */
    private function lamMoiBanGhi(): void
    {
        $this->record->refresh()->load(DisputeResource::QUAN_HE);
    }

    private static function canDecide(): bool
    {
        return auth()->user()?->coQuyen(QuyenAdmin::QUYET_DINH_KHIEU_NAI) ?? false;
    }

    private static function currentAdmin(): User
    {
        $admin = auth()->user();
        abort_unless($admin instanceof User, 403);

        return $admin;
    }

    private static function logAction(User $admin, KhieuNai $record, string $action): void
    {
        Log::channel('admin')->notice('Thao tác khiếu nại', [
            'admin_id' => $admin->id,
            'khieu_nai_id' => $record->id,
            'hanh_dong' => $action,
        ]);
    }
}
