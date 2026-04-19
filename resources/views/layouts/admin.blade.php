<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quản trị') — CinePass</title>
    <link rel="stylesheet" href="{{ asset('css/admin-cinepass.css') }}?v=1">
    @stack('styles')
</head>
<body class="cp-admin-body">
<div class="cp-admin">
    <aside class="cp-admin__sidebar">
        <div class="cp-admin__brand">
            <div class="cp-admin__brand-mark">CINEPASS</div>
            <div class="cp-admin__brand-sub">Quản lý rạp &amp; suất chiếu</div>
        </div>
        <nav class="cp-admin__nav">
            <div class="cp-admin__nav-label">Tổng quan</div>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">▣</span> Dashboard
            </a>

            <div class="cp-admin__nav-label">Nội dung</div>
            <a href="{{ route('admin.movies.index') }}" class="{{ request()->routeIs('admin.movies.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">🎬</span> Phim
            </a>
            <a href="{{ route('admin.genres.index') }}" class="{{ request()->routeIs('admin.genres.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">◎</span> Thể loại
            </a>
            <a href="{{ route('admin.news.index') }}" class="{{ request()->routeIs('admin.news.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">📰</span> Tin tức
            </a>

            <div class="cp-admin__nav-label">Vận hành rạp</div>
            <a href="{{ route('admin.raps.index') }}" class="{{ request()->routeIs('admin.raps.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">🏢</span> Chi nhánh / Rạp
            </a>
            <a href="{{ route('admin.rooms.index') }}" class="{{ request()->routeIs('admin.rooms.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">▦</span> Phòng chiếu
            </a>
            <a href="{{ route('admin.schedules.index') }}" class="{{ request()->routeIs('admin.schedules.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">📅</span> Lịch theo phim &amp; rạp
            </a>
            <a href="{{ route('admin.time-slots.index') }}" class="{{ request()->routeIs('admin.time-slots.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">🕐</span> Suất chiếu
            </a>
            <a href="{{ route('admin.seat-prices.index') }}" class="{{ request()->routeIs('admin.seat-prices.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">¥</span> Giá ghế
            </a>
            <a href="{{ route('admin.combos.index') }}" class="{{ request()->routeIs('admin.combos.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">🍿</span> Combo
            </a>

            <div class="cp-admin__nav-label">Khách &amp; hệ thống</div>
            <a href="{{ route('admin.customers.index') }}" class="{{ request()->routeIs('admin.customers.*') ? 'is-active' : '' }}">
                <span class="cp-admin__nav-icon">👤</span> Khách hàng
            </a>
            @if((int) (session('admin')['vai_tro'] ?? 0) === 1)
                <a href="{{ route('admin.staff.index') }}" class="{{ request()->routeIs('admin.staff.*') ? 'is-active' : '' }}">
                    <span class="cp-admin__nav-icon">⚙</span> Tài khoản quản trị
                </a>
            @endif
        </nav>
        <div class="cp-admin__sidebar-foot">
            <form method="post" action="{{ route('admin.logout') }}" style="margin:0 0 12px;">
                @csrf
                <button type="submit" class="btn btn-secondary" style="width:100%;">Đăng xuất</button>
            </form>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="cp-admin-link" style="font-size:13px;">Mở trang khách →</a>
        </div>
    </aside>
    <div class="cp-admin__main">
        <div class="cp-admin__content">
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
</div>
@stack('scripts')
</body>
</html>
