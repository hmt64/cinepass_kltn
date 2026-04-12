@extends('layouts.site')

@section('title', 'Đăng ký')

@section('content')
    <div class="auth-wrapper cp-auth-login cp-auth-register">
        <div class="auth-container auth-container--login-guest">
            <div class="auth-action-left">
                <div class="auth-form-outer">
                    <header class="cp-auth-login__header">
                        <p class="cp-auth-login__kicker">CinePass</p>
                        <h2 class="cp-auth-login__title auth-form-title">Đăng ký</h2>
                        <p class="cp-auth-login__lead">Tạo tài khoản để đặt vé và nhận ưu đãi.</p>
                    </header>

                    @isset($thongbao)
                        <div class="cp-auth-login__alerts">
                            <p class="cp-auth-login__notice{{ str_contains((string) $thongbao, 'thành công') ? ' cp-auth-login__notice--ok' : '' }}">{{ $thongbao }}</p>
                        </div>
                    @endisset

                    <form class="login-form cp-auth-login__form" method="post" action="{{ route('account.register.submit') }}">
                        @csrf
                        <label class="cp-auth-login__label" for="reg-name">Họ và tên</label>
                        <input id="reg-name" class="auth-form-input cp-auth-login__input" type="text" name="name" placeholder="Nguyễn Văn A" value="{{ old('name') }}" required autocomplete="name">

                        <label class="cp-auth-login__label" for="reg-phone">Số điện thoại</label>
                        <input id="reg-phone" class="auth-form-input cp-auth-login__input" type="text" name="phone" placeholder="09xx xxx xxx" value="{{ old('phone') }}" required autocomplete="tel">

                        <label class="cp-auth-login__label" for="reg-address">Địa chỉ</label>
                        <input id="reg-address" class="auth-form-input cp-auth-login__input" type="text" name="dia_chi" placeholder="Số nhà, đường, quận/huyện" value="{{ old('dia_chi') }}" required autocomplete="street-address">

                        <label class="cp-auth-login__label" for="reg-user">Tên đăng nhập</label>
                        <input id="reg-user" class="auth-form-input cp-auth-login__input" type="text" name="user" placeholder="Chỉ chữ, số và dấu _" value="{{ old('user') }}" required autocomplete="username">

                        <label class="cp-auth-login__label" for="reg-email">Email</label>
                        <input id="reg-email" class="auth-form-input cp-auth-login__input" type="email" name="email" placeholder="email@example.com" value="{{ old('email') }}" required autocomplete="email">

                        <label class="cp-auth-login__label" for="reg-pass">Mật khẩu</label>
                        <input id="reg-pass" class="auth-form-input cp-auth-login__input" type="password" name="pass" placeholder="Tối thiểu 6 ký tự" required autocomplete="new-password">

                        <div class="footer-action cp-auth-login__actions">
                            <input type="submit" class="auth-submit cp-auth-login__submit" value="Đăng ký">
                            <a href="{{ route('account.login') }}" class="auth-btn-direct cp-auth-login__register">Đã có tài khoản? Đăng nhập</a>
                        </div>
                    </form>
                </div>
            </div>
            <div class="auth-action-right">
                <div class="auth-image cp-auth-login__visual">
                    <img src="{{ asset('site/login-ui2/login-ui2/assets/Rạp chiếu phim Xanh dương  Áp phích Hội thảo.png') }}" alt="CinePass">
                </div>
            </div>
        </div>
    </div>
@endsection
