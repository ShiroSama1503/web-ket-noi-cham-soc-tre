{{-- Khung thương hiệu bên trái trang đăng nhập admin (App\Filament\Pages\Auth\DangNhap). --}}
@php
    $tinhNang = [
        ['Duyệt hồ sơ KYC', 'Xem giấy tờ, duyệt hoặc từ chối, cấp huy hiệu xác minh cho người giữ trẻ.',
            '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>'],
        ['Tiền & đối soát', 'Xác nhận tiền vào, duyệt rút tiền, theo dõi tiền đang tạm giữ.',
            '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>'],
        ['Khiếu nại & đánh giá', 'Ra quyết định khiếu nại, ẩn đánh giá vi phạm.',
            '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10M12 3v18M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>'],
        ['Phân quyền theo vai trò', 'Super Admin · Admin · Kiểm duyệt viên · Tài chính.',
            '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>'],
    ];
@endphp

<aside class="cn-login-aside" aria-label="Giới thiệu trang quản trị">
    <div class="cn-login-aside__brand">
        <img src="{{ asset('images/logo.svg') }}" alt="" width="44" height="44">
        <span>Kết Nối Chăm Sóc Trẻ</span>
    </div>

    <div class="cn-login-aside__body">
        <p class="cn-login-aside__eyebrow">Trang quản trị</p>
        <h2 class="cn-login-aside__title">An toàn của bé bắt đầu từ khâu kiểm duyệt.</h2>

        <ul class="cn-login-aside__list">
            @foreach ($tinhNang as [$ten, $moTa, $icon])
                <li>
                    <span class="cn-login-aside__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                    </span>
                    <span><strong>{{ $ten }}</strong><br>{{ $moTa }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <p class="cn-login-aside__foot">
        Phụ huynh và người giữ trẻ đăng nhập tại
        <a href="{{ config('app.frontend_url') }}">trang web CareNest</a>.
    </p>
</aside>
