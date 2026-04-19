@extends('layouts.admin')

@section('title', 'Tổng quan')

@section('content')
    <h1>Tổng quan</h1>
    <p style="color:var(--cp-admin-muted);margin:0 0 22px;max-width:720px;">
        Xin chào <strong style="color:var(--cp-admin-text);">{{ session('admin.name') ?? session('admin.user') }}</strong>
        — {{ (int) (session('admin.vai_tro') ?? 0) === 2 ? 'Quản lý rạp' : 'Siêu quản trị' }}.
        Dùng menu bên trái để quản lý <strong>chi nhánh</strong>, <strong>phòng</strong>, <strong>lịch theo từng rạp</strong> và <strong>suất chiếu</strong>.
    </p>

    <div class="stats">
        <div class="stat"><b>{{ $counts['movies'] ?? 0 }}</b><span>Phim</span></div>
        <div class="stat"><b>{{ $counts['genres'] ?? 0 }}</b><span>Thể loại</span></div>
        <div class="stat"><b>{{ $counts['raps'] ?? 0 }}</b><span>Chi nhánh</span></div>
        <div class="stat"><b>{{ $counts['rooms'] ?? 0 }}</b><span>Phòng chiếu</span></div>
        <div class="stat"><b>{{ $counts['customers'] ?? 0 }}</b><span>Khách</span></div>
        <div class="stat"><b>{{ $counts['tickets'] ?? 0 }}</b><span>Vé đã đặt</span></div>
    </div>

    <div class="card">
        <p style="margin:0 0 12px;color:var(--cp-admin-muted);font-size:14px;line-height:1.6;">
            Mỗi <strong style="color:var(--cp-admin-text);">lịch chiếu</strong> gắn với một <strong style="color:var(--cp-admin-text);">rạp</strong>;
            khung giờ chỉ được đặt ở <strong style="color:var(--cp-admin-text);">phòng thuộc đúng rạp đó</strong>. Trên trang khách, khách chọn chi nhánh để xem phim và suất tương ứng.
        </p>
        <p style="margin:0;color:var(--cp-admin-muted);font-size:14px;">Đăng nhập nhân viên qua <code>vai_tro</code> 1 (siêu admin) hoặc 2 (quản lý).</p>
    </div>
@endsection
