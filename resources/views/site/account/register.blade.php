@extends('layouts.site')

@section('title', 'Đăng ký')

@section('content')
    <link rel="stylesheet" href="{{ asset('site/login-ui2/login-ui2/css/style.css') }}">
    <div class="auth-wrapper">
        <div class="auth-container" style="margin-top: 60px;">
            <div class="auth-action-left">
                <div class="auth-form-outer">
                    <h2 class="auth-form-title">Đăng ký</h2>
                    @isset($thongbao)
                        <p style="color:#ffb700;">{{ $thongbao }}</p>
                    @endisset
                    <form method="post" action="{{ route('account.register.submit') }}">
                        @csrf
                        <input class="auth-form-input" name="name" placeholder="Họ tên" required>
                        <input class="auth-form-input" name="phone" placeholder="Số điện thoại" required>
                        <input class="auth-form-input" name="dia_chi" placeholder="Địa chỉ" required>
                        <input class="auth-form-input" name="user" placeholder="Tên đăng nhập" required>
                        <input class="auth-form-input" type="email" name="email" placeholder="Email" required>
                        <input class="auth-form-input" type="password" name="pass" placeholder="Mật khẩu" required>
                        <input type="submit" class="auth-submit" value="Đăng ký" style="margin-top:12px;">
                    </form>
                    <p style="margin-top:16px;"><a href="{{ route('account.login') }}">Đã có tài khoản? Đăng nhập</a></p>
                </div>
            </div>
            <div class="auth-action-right">
                <div class="auth-image">
                    <img src="{{ asset('site/login-ui2/login-ui2/assets/Rạp chiếu phim Xanh dương  Áp phích Hội thảo.png') }}" alt="register">
                </div>
            </div>
        </div>
    </div>
@endsection
