@extends('layouts.site')

@section('title', 'Đổi mật khẩu')

@section('content')
    <section class="container" style="max-width:480px;margin:40px auto;padding:20px;color:#fff;">
        <h1>Đổi mật khẩu</h1>
        @isset($error)
            <p style="color:#fbbf24;">{{ $error }}</p>
        @endisset
        <form method="post" action="{{ route('account.change-password') }}">
            @csrf
            <input type="hidden" name="id" value="{{ session('user.id') }}">
            <p><input type="password" name="pass" placeholder="Mật khẩu cũ" style="width:100%;padding:10px;"></p>
            <p><input type="password" name="passmoi" placeholder="Mật khẩu mới" style="width:100%;padding:10px;"></p>
            <p><input type="password" name="passmoi1" placeholder="Nhập lại mật khẩu mới" style="width:100%;padding:10px;"></p>
            <button type="submit" name="capnhat" value="1">Cập nhật</button>
        </form>
    </section>
@endsection
