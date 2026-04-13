@extends('layouts.admin')

@section('title', 'Thêm quản trị viên')

@section('content')
    <h1>Thêm tài khoản quản trị</h1>
    <p><a href="{{ route('admin.staff.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.staff.store') }}">
            @csrf
            <label for="name">Họ tên</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="190">

            <label for="user">Tên đăng nhập</label>
            <input type="text" id="user" name="user" value="{{ old('user') }}" required maxlength="190" autocomplete="username">

            <label for="pass">Mật khẩu</label>
            <input type="password" id="pass" name="pass" required minlength="4" maxlength="190" autocomplete="new-password">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="190">

            <label for="phone">Điện thoại</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" maxlength="50">

            <label for="dia_chi">Địa chỉ</label>
            <textarea id="dia_chi" name="dia_chi" maxlength="500">{{ old('dia_chi') }}</textarea>

            <label for="vai_tro">Vai trò</label>
            <select id="vai_tro" name="vai_tro" required>
                <option value="1" @selected((int)old('vai_tro') === 1)>1 — Quản trị viên</option>
                <option value="2" @selected((int)old('vai_tro', 2) === 2)>2 — Nhân viên</option>
            </select>

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="{{ route('admin.staff.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
