{{-- CSS riêng trang đăng nhập admin. Chỉ áp khi có .cn-login-aside (trang DangNhap) — không ảnh hưởng trang khác. --}}
<style>
    .fi-simple-layout:has(.cn-login-aside) {
        background: #f8fafc;
    }

    .cn-login-aside {
        display: none;
    }

    @media (min-width: 1024px) {
        .fi-simple-layout:has(.cn-login-aside) {
            display: grid;
            grid-template-columns: minmax(380px, 44%) 1fr;
            align-items: stretch;
            min-height: 100dvh;
            padding: 0;
        }

        /* Khung trái đã có logo — ẩn logo lặp trong thẻ form. */
        .fi-simple-layout:has(.cn-login-aside) .fi-simple-header .fi-logo {
            display: none;
        }

        .fi-simple-layout:has(.cn-login-aside) > .fi-simple-main-ctn {
            grid-column: 2;
            grid-row: 1;
        }

        .cn-login-aside {
            grid-column: 1;
            grid-row: 1;
            align-self: stretch;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 2.5rem;
            padding: 3rem 3.5rem;
            color: #f0fdfa;
            background:
                radial-gradient(circle at 85% 10%, rgb(255 255 255 / .12) 0, transparent 40%),
                radial-gradient(circle at 0% 100%, rgb(45 212 191 / .25) 0, transparent 45%),
                linear-gradient(160deg, #0f766e 0%, #115e59 55%, #134e4a 100%);
        }
    }

    .cn-login-aside__brand {
        display: flex;
        align-items: center;
        gap: .75rem;
        font-weight: 700;
        font-size: 1.125rem;
    }

    .cn-login-aside__brand img {
        border-radius: .75rem;
        background: #fff;
        padding: .25rem;
    }

    .cn-login-aside__eyebrow {
        font-size: .8125rem;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #99f6e4;
    }

    .cn-login-aside__title {
        margin-top: .75rem;
        max-width: 26rem;
        font-size: 2rem;
        line-height: 1.25;
        font-weight: 700;
        color: #fff;
    }

    .cn-login-aside__list {
        margin-top: 2.25rem;
        display: grid;
        gap: 1.25rem;
        max-width: 28rem;
    }

    .cn-login-aside__list li {
        display: flex;
        gap: .875rem;
        font-size: .9375rem;
        line-height: 1.5;
        color: #ccfbf1;
    }

    .cn-login-aside__list strong {
        color: #fff;
        font-weight: 600;
    }

    .cn-login-aside__icon {
        flex: none;
        display: grid;
        place-items: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: .75rem;
        background: rgb(255 255 255 / .12);
        color: #fff;
    }

    .cn-login-aside__foot {
        font-size: .875rem;
        color: #99f6e4;
    }

    .cn-login-aside__foot a {
        color: #fff;
        font-weight: 600;
        text-decoration: underline;
        text-underline-offset: 3px;
    }
</style>
