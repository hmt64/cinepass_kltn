<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quản trị') — CinePass</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:400,500,700">
    <style>
        body { margin: 0; font-family: Roboto, "Segoe UI", sans-serif; background: #0f172a; color: #e2e8f0; font-size: 15px; }
        a { color: #facc15; }
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: 248px; background: #020617; padding: 20px 0; flex-shrink: 0; border-right: 1px solid #1e293b; }
        .sidebar .brand { padding: 0 20px 20px; font-weight: 800; color: #facc15; font-size: 14px; letter-spacing: 0.04em; }
        .sidebar a { display: block; padding: 11px 20px; color: #cbd5e1; text-decoration: none; font-size: 14px; }
        .sidebar a:hover { background: #1e293b; color: #fff; }
        .main { flex: 1; padding: 28px 32px; min-width: 0; }
        h1 { font-size: 1.5rem; margin: 0 0 20px; color: #f8fafc; }
        .card { background: #1e293b; border-radius: 12px; padding: 22px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border-bottom: 1px solid #334155; padding: 10px 8px; text-align: left; vertical-align: top; }
        th { color: #94a3b8; font-weight: 600; }
        input, select, textarea { box-sizing: border-box; width: 100%; max-width: 520px; padding: 10px 12px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #f1f5f9; }
        textarea { min-height: 120px; max-width: 100%; }
        label { display: block; margin: 14px 0 6px; color: #cbd5e1; font-size: 13px; }
        .row-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        button, .btn { padding: 10px 18px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-primary { background: #facc15; color: #0f172a; }
        .btn-danger { background: #b91c1c; color: #fff; }
        .btn-secondary { background: #334155; color: #fff; }
        .btn-outline { background: transparent; border: 1px solid #64748b; color: #e2e8f0; }
        .flash-ok { color: #4ade80; margin-bottom: 16px; }
        .flash-err { background: #7f1d1d; color: #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
        .flash-err ul { margin: 0; padding-left: 18px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 14px; margin-bottom: 24px; }
        .stat { background: #1e293b; border-radius: 10px; padding: 16px; text-align: center; border: 1px solid #334155; }
        .stat b { display: block; font-size: 1.6rem; color: #facc15; }
        .stat span { font-size: 12px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
    </style>
    @stack('styles')
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">CINEPASS ADMIN</div>
        <a href="{{ route('admin.dashboard') }}">Trang chủ</a>
        <a href="{{ route('admin.genres.index') }}">Thể loại phim</a>
        <a href="{{ route('admin.movies.index') }}">Phim</a>
        <a href="{{ route('admin.news.index') }}">Tin tức</a>
        <a href="{{ route('admin.raps.index') }}">Rạp chiếu</a>
        <a href="{{ route('admin.rooms.index') }}">Phòng chiếu</a>
        <a href="{{ route('admin.schedules.index') }}">Lịch chiếu</a>
        <a href="{{ route('admin.time-slots.index') }}">Khung giờ chiếu</a>
        <a href="{{ route('admin.seat-prices.index') }}">Giá vé theo ghế</a>
        <a href="{{ route('admin.combos.index') }}">Combo bắp nước</a>
        @if((int) (session('admin')['vai_tro'] ?? 0) === 1)
            <a href="{{ route('admin.staff.index') }}">Tài khoản quản trị</a>
        @endif
        <a href="{{ route('admin.customers.index') }}">Khách hàng</a>
        <form method="post" action="{{ route('admin.logout') }}" style="margin-top: 28px; padding: 0 20px;">
            @csrf
            <button type="submit" class="btn btn-secondary" style="width: 100%;">Đăng xuất</button>
        </form>
        <div style="padding: 20px; font-size: 12px; color: #64748b;">
            <a href="{{ route('home') }}" target="_blank" rel="noopener">Xem trang khách →</a>
        </div>
    </aside>
    <div class="main">
        @if(session('ok'))
            <p class="flash-ok">{{ session('ok') }}</p>
        @endif
        @if($errors->any())
            <div class="flash-err">
                <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </div>
</div>
@stack('scripts')
</body>
</html>
