@extends('layouts.site')

@section('title', 'Tài khoản')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner">
            <header class="cp-page-header">
                <h1 class="cp-hero-title" style="font-size:1.5rem;">Cập nhật tài khoản</h1>
            </header>
            <div class="cp-card cp-form-stack">
                @isset($thongbao)
                    <p class="cp-flash-ok">{{ $thongbao }}</p>
                @endisset
                <form method="post" action="{{ route('account.profile.update') }}">
                    @csrf
                    <input type="hidden" name="id" value="{{ $account['id'] }}">
                    <label class="cp-label" for="prof-user">Tên đăng nhập</label>
                    <input id="prof-user" class="cp-input-dark" name="user" value="{{ old('user', $account['user'] ?? '') }}" required>
                    <label class="cp-label" for="prof-email">Email</label>
                    <input id="prof-email" class="cp-input-dark" name="email" type="email" value="{{ old('email', $account['email'] ?? '') }}" required>
                    <label class="cp-label" for="prof-phone">Số điện thoại</label>
                    <input id="prof-phone" class="cp-input-dark" name="phone" value="{{ old('phone', $account['phone'] ?? '') }}" required>
                    <label class="cp-label" for="prof-dc">Địa chỉ</label>
                    <input id="prof-dc" class="cp-input-dark" name="dia_chi" value="{{ old('dia_chi', $account['dia_chi'] ?? '') }}" required>
                    <div style="margin-top:1.5rem;">
                        <button type="submit" name="capnhat" value="1" class="cp-btn cp-btn--primary">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
