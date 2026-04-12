@extends('layouts.site')

@section('title', 'Tài khoản')

@section('content')
    <section class="container" style="max-width:560px;margin:40px auto;padding:20px;color:#fff;">
        <h1>Cập nhật tài khoản</h1>
        @isset($thongbao)
            <p style="color:#4ade80;">{{ $thongbao }}</p>
        @endisset
        <form method="post" action="{{ route('account.profile.update') }}">
            @csrf
            <input type="hidden" name="id" value="{{ $account['id'] }}">
            <label>Tên đăng nhập</label><br>
            <input name="user" value="{{ old('user', $account['user'] ?? '') }}" style="width:100%;padding:10px;margin:8px 0;"><br>
            <label>Email</label><br>
            <input name="email" value="{{ old('email', $account['email'] ?? '') }}" style="width:100%;padding:10px;margin:8px 0;"><br>
            <label>Số điện thoại</label><br>
            <input name="phone" value="{{ old('phone', $account['phone'] ?? '') }}" style="width:100%;padding:10px;margin:8px 0;"><br>
            <label>Địa chỉ</label><br>
            <input name="dia_chi" value="{{ old('dia_chi', $account['dia_chi'] ?? '') }}" style="width:100%;padding:10px;margin:8px 0;"><br>
            <button type="submit" name="capnhat" value="1" style="margin-top:16px;padding:10px 24px;">Cập nhật</button>
        </form>
    </section>
@endsection
