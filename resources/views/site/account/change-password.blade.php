@extends('layouts.site')

@section('title', 'Đổi mật khẩu')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner" style="max-width:520px;">
            <header class="cp-page-header">
                <h1 class="cp-hero-title" style="font-size:1.45rem;">Đổi mật khẩu</h1>
            </header>
            <div class="cp-card cp-form-stack">
                @isset($error)
                    <p style="color:#fbbf24;font-weight:600;">{{ $error }}</p>
                @endisset
                <form method="post" action="{{ route('account.change-password') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ session('user.id') }}">
                    <label class="cp-label" for="pw-old">Mật khẩu cũ</label>
                    <input id="pw-old" class="cp-input-dark" type="password" name="pass" required autocomplete="current-password">
                    <label class="cp-label" for="pw-new">Mật khẩu mới</label>
                    <input id="pw-new" class="cp-input-dark" type="password" name="passmoi" required autocomplete="new-password">
                    <label class="cp-label" for="pw-new2">Nhập lại mật khẩu mới</label>
                    <input id="pw-new2" class="cp-input-dark" type="password" name="passmoi1" required autocomplete="new-password">
                    <div style="margin-top:1.5rem;">
                        <button type="submit" name="capnhat" value="1" class="cp-btn cp-btn--primary">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
