<?php

namespace App\Filament\Resources\PaymentTransactions;

use App\Enums\LoaiGiaoDich;
use App\Enums\NhaCungCap;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiGiaoDich;
use App\Filament\Resources\PaymentTransactions\Pages\ListPaymentTransactions;
use App\Models\GiaoDichThanhToan;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\PhuHuynh;
use App\Models\User;
use App\Services\EscrowService;
use App\Services\PaymentService;
use App\Services\WalletService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class PaymentTransactionResource extends Resource
{
    protected static ?string $model = GiaoDichThanhToan::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Giao dịch';

    protected static ?string $modelLabel = 'giao dịch';

    protected static ?string $pluralModelLabel = 'giao dịch';

    protected static string|\UnitEnum|null $navigationGroup = 'Tài chính';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Mã nội bộ')->sortable(),
                TextColumn::make('don_dat_lich_id')->label('Đơn / Chuỗi')
                    ->formatStateUsing(fn ($state, GiaoDichThanhToan $record): string => $record->lich_dinh_ky_id
                        ? 'DK '.$record->lich_dinh_ky_id.' — Đợt '.$record->dot_thanh_toan
                        : ($state ? '#'.$state : '—'))
                    ->searchable(),
                TextColumn::make('withdrawal_recipient')
                    ->label('Người nhận rút tiền')
                    ->state(fn (GiaoDichThanhToan $record): ?string => self::isWithdrawal($record)
                        ? ($record->nguoiNhan?->ho_ten ?? 'Không tìm thấy người nhận')
                        : null)
                    ->description(fn (GiaoDichThanhToan $record): ?string => self::withdrawalContact($record))
                    ->visible(fn (): bool => self::canFinance()),
                TextColumn::make('withdrawal_bank')
                    ->label('Ngân hàng nhận')
                    ->state(fn (GiaoDichThanhToan $record): ?string => self::withdrawalProfile($record)?->ten_ngan_hang)
                    ->placeholder(fn (GiaoDichThanhToan $record): string => self::isWithdrawal($record) ? 'Chưa có thông tin' : '—')
                    ->visible(fn (): bool => self::canFinance()),
                TextColumn::make('withdrawal_account_holder')
                    ->label('Chủ tài khoản')
                    ->state(fn (GiaoDichThanhToan $record): ?string => self::withdrawalProfile($record)?->chu_tai_khoan)
                    ->placeholder(fn (GiaoDichThanhToan $record): string => self::isWithdrawal($record) ? 'Chưa có thông tin' : '—')
                    ->visible(fn (): bool => self::canFinance()),
                TextColumn::make('withdrawal_account_number')
                    ->label('Số tài khoản')
                    ->state(fn (GiaoDichThanhToan $record): ?string => self::withdrawalProfile($record)?->so_tai_khoan_ma_hoa)
                    ->placeholder(fn (GiaoDichThanhToan $record): string => self::isWithdrawal($record) ? 'Chưa có thông tin' : '—')
                    ->copyable()
                    ->visible(fn (): bool => self::canFinance()),
                TextColumn::make('loai_giao_dich')->label('Loại')->badge()
                    ->formatStateUsing(fn (LoaiGiaoDich $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('nha_cung_cap')->label('Nguồn')->badge()
                    ->formatStateUsing(fn (NhaCungCap $state): string => $state->label()),
                TextColumn::make('so_tien')->label('Số tiền')->money('VND', locale: 'vi')->sortable(),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (TrangThaiGiaoDich $state): string => $state->label()),
                TextColumn::make('ma_doi_soat_ngan_hang')->label('Mã đối soát')->searchable()->placeholder('—'),
                TextColumn::make('thoi_diem_thanh_toan')->label('Thời điểm')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('loai_giao_dich')->label('Loại')->options(collect(LoaiGiaoDich::cases())
                    ->mapWithKeys(fn (LoaiGiaoDich $type): array => [$type->value => $type->label()])),
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(collect(TrangThaiGiaoDich::cases())
                    ->mapWithKeys(fn (TrangThaiGiaoDich $state): array => [$state->value => $state->label()])),
                SelectFilter::make('nha_cung_cap')->label('Nguồn')->options(collect(NhaCungCap::cases())
                    ->mapWithKeys(fn (NhaCungCap $source): array => [$source->value => $source->label()])),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions(self::actions());
    }

    /** @return array<Action> */
    private static function actions(): array
    {
        return [
            ViewAction::make('viewRecipient')
                ->label('Thông tin người nhận')
                ->modalHeading('Thông tin người nhận rút tiền')
                ->modalWidth('lg')
                ->infolist([
                    Section::make('Thông tin người dùng')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('recipient_name')
                                ->label('Họ tên')
                                ->state(fn (GiaoDichThanhToan $record): string => $record->nguoiNhan?->ho_ten ?? 'Không tìm thấy người nhận'),
                            TextEntry::make('recipient_role')
                                ->label('Vai trò')
                                ->state(fn (GiaoDichThanhToan $record): string => $record->nguoiNhan?->vai_tro->label() ?? '—'),
                            TextEntry::make('recipient_email')
                                ->label('Email')
                                ->state(fn (GiaoDichThanhToan $record): string => $record->nguoiNhan?->email ?? '—'),
                            TextEntry::make('recipient_phone')
                                ->label('Số điện thoại')
                                ->state(fn (GiaoDichThanhToan $record): string => $record->nguoiNhan?->so_dien_thoai ?: 'Chưa cập nhật'),
                        ]),
                    Section::make('Thông tin chuyển khoản')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('withdrawal_bank')
                                ->label('Ngân hàng')
                                ->state(fn (GiaoDichThanhToan $record): string => self::withdrawalProfile($record)?->ten_ngan_hang ?: 'Chưa cập nhật'),
                            TextEntry::make('withdrawal_account_holder')
                                ->label('Chủ tài khoản')
                                ->state(fn (GiaoDichThanhToan $record): string => self::withdrawalProfile($record)?->chu_tai_khoan ?: 'Chưa cập nhật'),
                            TextEntry::make('withdrawal_account_number')
                                ->label('Số tài khoản')
                                ->state(fn (GiaoDichThanhToan $record): string => self::withdrawalProfile($record)?->so_tai_khoan_ma_hoa ?: 'Chưa cập nhật')
                                ->copyable()
                                ->columnSpanFull(),
                            TextEntry::make('withdrawal_amount')
                                ->label('Số tiền rút')
                                ->money('VND', locale: 'vi')
                                ->state(fn (GiaoDichThanhToan $record): int => $record->so_tien),
                            TextEntry::make('withdrawal_status')
                                ->label('Trạng thái')
                                ->state(fn (GiaoDichThanhToan $record): string => $record->trang_thai->label()),
                        ]),
                ])
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Đóng')
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance() && self::isWithdrawal($record)),
            Action::make('confirmIncoming')
                ->label('Xác nhận đã nhận tiền')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Xác nhận tiền chuyển khoản')
                ->schema([
                    TextInput::make('ma_doi_soat')
                        ->label('Mã đối soát ngân hàng')
                        ->required()
                        ->maxLength(150)
                        ->unique(table: GiaoDichThanhToan::class, column: 'ma_doi_soat_ngan_hang'),
                    TextInput::make('so_tien_thuc_nhan')->label('Số tiền thực nhận (₫)')->numeric()->integer()->minValue(1)->required(),
                    Textarea::make('ghi_chu')->label('Ghi chú')->required()->maxLength(255),
                ])
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance()
                    && $record->trang_thai === TrangThaiGiaoDich::PENDING
                    && in_array($record->loai_giao_dich, [
                        LoaiGiaoDich::DAT_COC,
                        LoaiGiaoDich::THANH_TOAN_CON_LAI,
                        LoaiGiaoDich::THANH_TOAN_TOAN_BO,
                    ], true))
                ->action(function (GiaoDichThanhToan $record, array $data): void {
                    $admin = self::currentAdmin();
                    $result = app(PaymentService::class)->nhanChuyenKhoan(
                        PaymentService::noiDungYeuCau($record),
                        (int) $data['so_tien_thuc_nhan'],
                        $data['ma_doi_soat'],
                        ['admin_action' => [
                            'admin_id' => $admin->id,
                            'at' => now()->toIso8601String(),
                            'note' => $data['ghi_chu'],
                        ]],
                    );
                    if ($result['ket_qua'] === 'DA_XU_LY_TRUOC') {
                        Notification::make()->danger()->title('Mã đối soát này đã được xử lý trước đó')->send();

                        return;
                    }
                    self::logAction($admin, $record, 'xac_nhan_tien_vao');
                    Notification::make()->success()->title('Đã ghi nhận chuyển khoản')->body('Kết quả: '.$result['ket_qua'])->send();
                }),
            Action::make('assignUnknown')
                ->label('Gán vào ví phụ huynh')
                ->color('warning')
                ->requiresConfirmation()
                ->schema([
                    Select::make('nguoi_dung_id')
                        ->label('Phụ huynh nhận tiền')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => NguoiDung::query()
                            ->where('vai_tro', 'PHU_HUYNH')
                            ->where(fn (Builder $query) => $query->where('ho_ten', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%"))
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (NguoiDung $user): array => [$user->id => "{$user->ho_ten} ({$user->email})"])
                            ->all())
                        ->getOptionLabelUsing(fn ($value): ?string => ($user = NguoiDung::find($value)) ? "{$user->ho_ten} ({$user->email})" : null)
                        ->required(),
                    Textarea::make('ghi_chu')->label('Ghi chú')->required()->maxLength(255),
                ])
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance()
                    && $record->loai_giao_dich === LoaiGiaoDich::NAP_VI
                    && $record->trang_thai === TrangThaiGiaoDich::CHUA_XAC_DINH)
                ->action(function (GiaoDichThanhToan $record, array $data): void {
                    $admin = self::currentAdmin();
                    $user = NguoiDung::findOrFail($data['nguoi_dung_id']);
                    app(PaymentService::class)->ganNapChuaXacDinhVaoVi($record, $user, $admin, $data['ghi_chu']);
                    self::logAction($admin, $record, 'gan_tien_chua_xac_dinh_vao_vi');
                    Notification::make()->success()->title('Đã cộng tiền vào ví phụ huynh')->send();
                }),
            Action::make('refundUnknown')
                ->label('Đã hoàn lại người chuyển')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Chỉ xác nhận sau khi đã chuyển khoản hoàn lại ngoài hệ thống.')
                ->schema([
                    TextInput::make('ma_doi_soat_hoan')->label('Mã đối soát khoản hoàn')->required()->maxLength(150),
                    Textarea::make('ghi_chu')->label('Ghi chú')->required()->maxLength(255),
                ])
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance()
                    && $record->loai_giao_dich === LoaiGiaoDich::NAP_VI
                    && $record->trang_thai === TrangThaiGiaoDich::CHUA_XAC_DINH)
                ->action(function (GiaoDichThanhToan $record, array $data): void {
                    $admin = self::currentAdmin();
                    app(PaymentService::class)->ghiNhanHoanTienChuaXacDinh($record, $admin, $data['ma_doi_soat_hoan'], $data['ghi_chu']);
                    self::logAction($admin, $record, 'hoan_tien_chua_xac_dinh');
                    Notification::make()->success()->title('Đã ghi nhận khoản tiền hoàn lại')->send();
                }),
            Action::make('paidOut')
                ->label('Đã chuyển khoản')
                ->color('success')
                ->requiresConfirmation()
                ->schema([
                    TextInput::make('ma_doi_soat')->label('Mã đối soát ngân hàng')->required()->maxLength(150),
                    Textarea::make('ghi_chu')->label('Ghi chú')->required()->maxLength(255),
                ])
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance()
                    && $record->loai_giao_dich === LoaiGiaoDich::RUT_TIEN
                    && $record->trang_thai === TrangThaiGiaoDich::PENDING)
                ->action(function (GiaoDichThanhToan $record, array $data): void {
                    $admin = self::currentAdmin();
                    app(WalletService::class)->xacNhanRutTien($record, $data['ma_doi_soat'], $admin, $data['ghi_chu']);
                    self::logAction($admin, $record, 'xac_nhan_rut_tien');
                    Notification::make()->success()->title('Đã xác nhận chuyển khoản rút tiền')->send();
                }),
            Action::make('payoutFailed')
                ->label('Thất bại')
                ->color('danger')
                ->requiresConfirmation()
                ->schema([
                    Textarea::make('ly_do')->label('Lý do thất bại')->required()->maxLength(255),
                ])
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance()
                    && $record->loai_giao_dich === LoaiGiaoDich::RUT_TIEN
                    && $record->trang_thai === TrangThaiGiaoDich::PENDING)
                ->action(function (GiaoDichThanhToan $record, array $data): void {
                    $admin = self::currentAdmin();
                    app(WalletService::class)->rutTienThatBai($record, $data['ly_do'], $admin);
                    self::logAction($admin, $record, 'bao_loi_lenh_rut_tien');
                    Notification::make()->success()->title('Đã đánh dấu thất bại và hoàn tiền vào ví')->send();
                }),
            Action::make('refundPaid')
                ->label('Đã hoàn tiền')
                ->color('success')
                ->requiresConfirmation()
                ->schema([
                    TextInput::make('ma_doi_soat')->label('Mã đối soát ngân hàng')->required()->maxLength(150),
                    Textarea::make('ghi_chu')->label('Ghi chú')->required()->maxLength(255),
                ])
                ->visible(fn (GiaoDichThanhToan $record): bool => self::canFinance()
                    && $record->loai_giao_dich === LoaiGiaoDich::HOAN_TIEN
                    && $record->nha_cung_cap === NhaCungCap::BANK_TRANSFER
                    && $record->trang_thai === TrangThaiGiaoDich::PENDING)
                ->action(function (GiaoDichThanhToan $record, array $data): void {
                    $admin = self::currentAdmin();
                    app(EscrowService::class)->xacNhanHoanTienNganHang($record, $admin, $data['ma_doi_soat'], $data['ghi_chu']);
                    self::logAction($admin, $record, 'xac_nhan_hoan_tien_ngan_hang');
                    Notification::make()->success()->title('Đã xác nhận hoàn tiền về ngân hàng')->send();
                }),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'donDatLich',
            'lichDinhKy',
            'nguoiThanhToan',
            'nguoiNhan.phuHuynh',
            'nguoiNhan.nguoiGiuTre',
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPaymentTransactions::route('/')];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', static::getModel()) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->can('view', $record) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    private static function canFinance(): bool
    {
        return auth()->user()?->coQuyen(QuyenAdmin::XEM_GIAO_DICH) ?? false;
    }

    private static function isWithdrawal(GiaoDichThanhToan $record): bool
    {
        return $record->loai_giao_dich === LoaiGiaoDich::RUT_TIEN;
    }

    private static function withdrawalProfile(GiaoDichThanhToan $record): PhuHuynh|NguoiGiuTre|null
    {
        return self::isWithdrawal($record) ? $record->nguoiNhan?->hoSo() : null;
    }

    private static function withdrawalContact(GiaoDichThanhToan $record): ?string
    {
        if (! self::isWithdrawal($record) || ! $record->nguoiNhan) {
            return null;
        }

        return collect([$record->nguoiNhan->email, $record->nguoiNhan->so_dien_thoai])
            ->filter()
            ->implode(' · ');
    }

    private static function currentAdmin(): User
    {
        $admin = auth()->user();
        abort_unless($admin instanceof User, 403);

        return $admin;
    }

    private static function logAction(User $admin, GiaoDichThanhToan $record, string $action): void
    {
        Log::channel('admin')->notice('Thao tác giao dịch thanh toán', [
            'admin_id' => $admin->id,
            'giao_dich_id' => $record->id,
            'hanh_dong' => $action,
        ]);
    }
}
