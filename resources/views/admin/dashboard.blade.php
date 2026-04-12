@extends('layouts.admin')

@section('title', 'Tổng quan')

@section('content')
    <h1>Tổng quan</h1>
    <p style="color:#94a3b8;margin-bottom:20px;">Chào <strong style="color:#e2e8f0;">{{ session('admin.name') ?? session('admin.user') }}</strong>
        (vai trò: {{ (int) (session('admin.vai_tro') ?? 0) === 2 ? 'Quản lý' : 'Nhân viên' }})</p>

    <div class="stats">
        <div class="stat"><b>{{ $counts['movies'] ?? 0 }}</b><span>Phim</span></div>
        <div class="stat"><b>{{ $counts['genres'] ?? 0 }}</b><span>Thể loại</span></div>
        <div class="stat"><b>{{ $counts['customers'] ?? 0 }}</b><span>Khách</span></div>
        <div class="stat"><b>{{ $counts['tickets'] ?? 0 }}</b><span>Vé (đã đặt)</span></div>
    </div>

    <div class="card">
        <p style="margin:0 0 12px;color:#94a3b8;font-size:14px;">Đã chuyển các chức năng cơ bản từ admin PHP: đăng nhập nhân viên (<code>vai_tro</code> 1 hoặc 2), thể loại phim, phim, danh sách khách.</p>
        <p style="margin:0;color:#94a3b8;font-size:14px;">Suất chiếu, phòng, vé chi tiết, doanh thu, feedback… có thể bổ sung theo nhu cầu.</p>
    </div>
@endsection
