@extends('layouts.site')

@section('title', 'Đăng nhập')

@section('content')
    <link rel="stylesheet" href="{{ asset('site/login-ui2/login-ui2/css/style.css') }}">
    <div class="auth-wrapper">
        <div class="auth-container" style="margin-top: 80px;">
            <div class="auth-action-left">
                <div class="auth-form-outer">
                    @php $user = session('user'); @endphp
                    @if($user)
                        <h3>Xin chào: {{ $user['name'] ?? '' }}</h3>
                        <p style="margin:12px 0;"><a href="{{ route('account.profile') }}" class="auth-btn-direct">Cập nhật tài khoản</a></p>
                        <p style="margin:12px 0;"><a href="{{ route('tickets.index') }}" class="auth-btn-direct">Vé đã mua</a></p>
                        <p style="margin:12px 0;"><a href="{{ route('account.change-password') }}" class="auth-btn-direct">Đổi mật khẩu</a></p>
                        <form method="post" action="{{ route('account.logout') }}" style="margin-top:16px;">
                            @csrf
                            <button type="submit" class="auth-submit">Đăng xuất</button>
                        </form>
                    @else
                        <h2 class="auth-form-title">Đăng nhập</h2>
                        <form class="login-form" method="post" action="{{ route('account.login.submit') }}">
                            @csrf
                            @if($errors->has('login'))
                                <p style="color:red;">{{ $errors->first('login') }}</p>
                            @endif
                            @isset($thongbao)
                                <p style="color:red;">{{ $thongbao }}</p>
                            @endisset
                            @isset($error)
                                <p style="color:red;">{{ $error }}</p>
                            @endisset
                            <input type="text" class="auth-form-input" name="user" placeholder="Tài khoản" required>
                            <input type="password" class="auth-form-input" name="pass" placeholder="Mật khẩu" required>
                            <div class="footer-action">
                                <input type="submit" value="Đăng nhập" class="auth-submit">
                                <a href="{{ route('account.register') }}" class="auth-btn-direct">Đăng ký</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
            <div class="auth-action-right">
                <div class="auth-image">
                    <img src="{{ asset('site/login-ui2/login-ui2/assets/Rạp chiếu phim Xanh dương  Áp phích Hội thảo.png') }}" alt="login">
                </div>
            </div>
        </div>
    </div>
@endsection
