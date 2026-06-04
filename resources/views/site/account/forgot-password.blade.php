@extends('layouts.site')

@section('title', 'Quên mật khẩu')

@section('content')
<div class="auth-wrapper cp-auth-login">
    <div class="auth-container auth-container--login-guest">
        <div class="auth-action-left">
            <div class="auth-form-outer">

                <header class="cp-auth-login__header">
                    <p class="cp-auth-login__kicker">CinePass</p>
                    <h2 class="cp-auth-login__title auth-form-title">Quên mật khẩu</h2>
                    <p class="cp-auth-login__lead">Nhập email đã đăng ký, chúng tôi sẽ gửi mật khẩu mới cho bạn.</p>
                </header>

                {{-- Thông báo lỗi --}}
                @isset($error)
                    <div class="cp-auth-login__alerts">
                        <p class="cp-auth-login__err">
                            <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;"></i>{{ $error }}
                        </p>
                    </div>
                @endisset

                {{-- Thông báo thành công --}}
                @isset($success)
                    <div style="background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.35);border-radius:8px;padding:14px 16px;margin-bottom:20px;">
                        <p style="color:#4ade80;font-size:14px;margin:0;line-height:1.55;">
                            <i class="fa-solid fa-circle-check" style="margin-right:6px;"></i>{{ $success }}
                        </p>
                    </div>
                    <div style="text-align:center;margin-top:8px;">
                        <a href="{{ route('account.login') }}"
                           style="display:inline-block;background:#facc15;color:#1a1200;font-weight:700;font-size:14px;padding:11px 28px;border-radius:8px;text-decoration:none;">
                            Về trang đăng nhập
                        </a>
                    </div>
                @else
                    <form class="login-form cp-auth-login__form"
                          method="post"
                          action="{{ route('account.forgot-password.submit') }}">
                        @csrf

                        <label class="cp-auth-login__label" for="fp-email">Email đã đăng ký</label>
                        <input id="fp-email"
                               type="email"
                               class="auth-form-input cp-auth-login__input"
                               name="email"
                               placeholder="example@email.com"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email">

                        <div class="footer-action cp-auth-login__actions" style="margin-top:20px;">
                            <input type="submit"
                                   value="Gửi mật khẩu mới"
                                   class="auth-submit cp-auth-login__submit"
                                   style="flex:1;">
                        </div>

                        <p style="text-align:center;margin-top:16px;font-size:13px;color:#94a3b8;">
                            <a href="{{ route('account.login') }}"
                               style="color:#facc15;text-decoration:none;font-weight:600;">
                                ← Quay lại đăng nhập
                            </a>
                        </p>
                    </form>
                @endisset

            </div>
        </div>
        <div class="auth-action-right">
            <div class="auth-image cp-auth-login__visual">
                <img src="{{ asset('site/login-ui2/login-ui2/assets/Rạp chiếu phim Xanh dương  Áp phích Hội thảo.png') }}"
                     alt="CinePass">
            </div>
        </div>
    </div>
</div>
@endsection
