@extends('layouts.site')

@section('title', 'Đăng nhập')

@section('content')
    @php $user = session('user'); @endphp
    <div class="auth-wrapper {{ $user ? 'cp-account-hub' : 'cp-auth-login' }}">
        <div class="auth-container {{ $user ? 'auth-container--account-hub' : 'auth-container--login-guest' }}">
            <div class="auth-action-left">
                <div class="auth-form-outer">
                    @if($user)
                        <header class="cp-account-hub__header">
                            <p class="cp-account-hub__kicker">Tài khoản CinePass</p>
                            <h2 class="cp-account-hub__title">Xin chào, <span class="cp-account-hub__name">{{ $user['name'] ?? 'bạn' }}</span></h2>
                            <p class="cp-account-hub__lead">Chọn thao tác bên dưới hoặc xem gợi ý sự kiện bên phải.</p>
                        </header>
                        <nav class="cp-account-hub__nav" aria-label="Menu tài khoản">
                            <a href="{{ route('account.profile') }}" class="cp-account-hub__link">
                                <span class="cp-account-hub__icon" aria-hidden="true"><i class="fa-solid fa-user-pen"></i></span>
                                <span class="cp-account-hub__link-text">Cập nhật tài khoản</span>
                                <span class="cp-account-hub__chev" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                            </a>
                            <a href="{{ route('tickets.index') }}" class="cp-account-hub__link">
                                <span class="cp-account-hub__icon" aria-hidden="true"><i class="fa-solid fa-ticket"></i></span>
                                <span class="cp-account-hub__link-text">Vé đã mua</span>
                                <span class="cp-account-hub__chev" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                            </a>
                            <a href="{{ route('account.change-password') }}" class="cp-account-hub__link">
                                <span class="cp-account-hub__icon" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
                                <span class="cp-account-hub__link-text">Đổi mật khẩu</span>
                                <span class="cp-account-hub__chev" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                            </a>
                        </nav>
                        <form method="post" action="{{ route('account.logout') }}" class="cp-account-hub__logout">
                            @csrf
                            <button type="submit" class="cp-account-hub__logout-btn">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                Đăng xuất
                            </button>
                        </form>
                    @else
                        <header class="cp-auth-login__header">
                            <p class="cp-auth-login__kicker">CinePass</p>
                            <h2 class="cp-auth-login__title auth-form-title">Đăng nhập</h2>
                            <p class="cp-auth-login__lead">Nhập tài khoản và mật khẩu để tiếp tục đặt vé.</p>
                        </header>
                        <form class="login-form cp-auth-login__form" method="post" action="{{ route('account.login.submit') }}">
                            @csrf
                            @if($errors->any() || isset($thongbao) || isset($error) || session('register_success'))
                                <div class="cp-auth-login__alerts">
                                    @if(session('register_success'))
                                        <p class="cp-auth-login__notice cp-auth-login__notice--ok">{{ session('register_success') }}</p>
                                    @endif
                                    @foreach($errors->all() as $message)
                                        <p class="cp-auth-login__err">{{ $message }}</p>
                                    @endforeach
                                    @isset($thongbao)
                                        <p class="cp-auth-login__err">{{ $thongbao }}</p>
                                    @endisset
                                    @isset($error)
                                        <p class="cp-auth-login__err">{{ $error }}</p>
                                    @endisset
                                </div>
                            @endif
                            <label class="cp-auth-login__label" for="login-user">Tài khoản</label>
                            <input id="login-user" type="text" class="auth-form-input cp-auth-login__input" name="user" placeholder="Tên đăng nhập" value="{{ old('user') }}" required autocomplete="username">
                            <label class="cp-auth-login__label" for="login-pass">Mật khẩu</label>
                            <input id="login-pass" type="password" class="auth-form-input cp-auth-login__input" name="pass" placeholder="••••••••" required autocomplete="current-password">
                            <div style="display:flex;justify-content:flex-end;margin:8px 0 18px;">
                                <a href="{{ route('account.forgot-password') }}"
                                   style="font-size:13px;color:#94a3b8;text-decoration:none;line-height:1;"
                                   onmouseover="this.style.color='#facc15'" onmouseout="this.style.color='#94a3b8'">
                                    Quên mật khẩu?
                                </a>
                            </div>
                            <div class="footer-action cp-auth-login__actions">
                                <input type="submit" value="Đăng nhập" class="auth-submit cp-auth-login__submit">
                                <a href="{{ route('account.register') }}" class="auth-btn-direct cp-auth-login__register">Đăng ký</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
            <div class="auth-action-right">
                <div class="auth-image {{ $user ? 'cp-account-hub__visual' : 'cp-auth-login__visual' }}">
                    <img src="{{ asset('site/login-ui2/login-ui2/assets/Rạp chiếu phim Xanh dương  Áp phích Hội thảo.png') }}" alt="Sự kiện CinePass">
                </div>
            </div>
        </div>
    </div>
@endsection
