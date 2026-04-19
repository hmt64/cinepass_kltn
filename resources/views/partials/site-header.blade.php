@php
    $user = session('user');
@endphp

<style>
    /* Giữ bố cục header custom (mã cũ header.php) và ghi đè gozha-nav / style3860 */
    .header-wrapper {
        background-color: #0f172a;
        color: #fff;
        font-family: Arial, sans-serif;
    }
    .header-top-banner {
        background-color: #e5e7eb;
        padding: 8px 0;
        display: flex;
        justify-content: center;
        align-items: center;
        position: relative;
        color: #333;
        font-size: 15px;
    }
    .header-top-banner .btn-open {
        margin-left: 15px;
        border: 1px solid #7c3aed;
        color: #7c3aed;
        padding: 2px 12px;
        border-radius: 4px;
        text-decoration: none;
        font-weight: bold;
    }
    .header-wrapper .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 15px;
        position: relative;
    }
    /* Theme style3860: .logo { position:absolute } khiến chữ CINEPASS đè lên nút — đưa logo vào luồng flex */
    .header-wrapper .logo {
        position: static !important;
        top: auto !important;
        left: auto !important;
        z-index: auto !important;
        flex-shrink: 0;
        margin-right: 16px;
        text-decoration: none;
        display: block;
        line-height: 1.15;
        white-space: nowrap;
    }
    .header-wrapper .logo .logo-text {
        font-family: Oswald, sans-serif;
        font-size: 26px;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .header-wrapper .logo .logo-text .logo-accent { color: #fcee21; }
    .header-wrapper .logo .logo-text .logo-rest { color: #fff; }
    .header-wrapper .logo img {
        height: 50px;
        width: auto;
        max-width: 160px;
        display: block;
    }
    .header-main {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px 0;
        flex-wrap: wrap;
        gap: 12px;
        position: relative;
        min-height: 52px;
    }
    /* Theme: .control-panel { position:absolute } — reset để nằm trong hàng nút */
    .header-wrapper .header-main .control-panel {
        position: static !important;
        right: auto !important;
        top: auto !important;
    }
    .header-right-group {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        flex: 1;
        justify-content: flex-end;
        min-width: 0;
    }
    .btn-ticket {
        background-color: #fde047;
        color: #000;
        padding: 10px 16px;
        border-radius: 6px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 15px;
    }
    .btn-combo {
        background-color: #7c3aed;
        color: #fff;
        padding: 10px 16px;
        border-radius: 6px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 15px;
    }
    .cp-header-rap-form {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .cp-header-rap-form label {
        font-size: 13px;
        color: #cbd5e1;
        white-space: nowrap;
    }
    .cp-header-rap-form select {
        background: #1e293b;
        color: #f8fafc;
        border: 1px solid rgba(250, 204, 21, 0.35);
        border-radius: 8px;
        padding: 8px 28px 8px 10px;
        font-size: 14px;
        font-weight: 600;
        max-width: 220px;
        cursor: pointer;
    }
    .cp-header-rap-pill {
        font-size: 13px;
        color: #fde68a;
        border: 1px solid rgba(250, 204, 21, 0.4);
        padding: 6px 12px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .search-box-wrap { position: relative; }
    .search-box-wrap input {
        background: #fff;
        color: #111827;
        caret-color: #111827;
        border: none;
        padding: 10px 40px 10px 20px;
        border-radius: 25px;
        width: 220px;
        outline: none;
        font-size: 15px;
    }
    .search-box-wrap input::placeholder {
        color: #64748b;
    }
    .search-box-wrap input:-webkit-autofill,
    .search-box-wrap input:-webkit-autofill:hover,
    .search-box-wrap input:-webkit-autofill:focus {
        -webkit-text-fill-color: #111827 !important;
        -webkit-box-shadow: 0 0 0 1000px #fff inset !important;
        box-shadow: 0 0 0 1000px #fff inset !important;
        transition: background-color 5000s ease-out 0s;
    }
    .search-box-wrap i {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #666;
        pointer-events: none;
    }
    .user-login {
        color: #fff;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 16px;
    }
    .lang-select {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 16px;
    }

    .header-wrapper #navigation-box {
        margin: 0 !important;
        padding: 12px 0 !important;
        min-height: 0 !important;
        background: transparent !important;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    .header-wrapper ul#navigation {
        float: none !important;
        display: flex !important;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        width: 100%;
        margin-right: 0 !important;
    }
    .header-wrapper ul#navigation > li {
        float: none !important;
        line-height: normal !important;
        min-height: 0 !important;
        padding: 0 8px !important;
        border: none !important;
    }
    .header-wrapper ul#navigation > li > a {
        color: #fff;
        text-decoration: none;
        font-size: 17px;
        font-weight: 500;
        text-transform: capitalize;
        padding: 8px 0 !important;
    }
    .header-wrapper ul#navigation li ul {
        background: #1a2a40 !important;
        min-width: 180px;
        z-index: 200;
    }
    .header-wrapper ul#navigation li ul li a {
        padding: 8px 20px !important;
    }
    .header-wrapper ul#navigation li ul li a:hover {
        background: #253954;
    }

    @media (min-width: 993px) {
        .header-wrapper ul#navigation > li > ul {
            top: 100% !important;
            left: 0 !important;
        }
        .header-wrapper .sub-nav-toggle {
            display: none !important;
        }
    }

    /* Icon menu mobile (fallback nếu thiếu ảnh gozha) */
    #navigation-toggle .icon-toggle {
        display: inline-block;
        width: 28px;
        height: 22px;
        position: relative;
    }
    #navigation-toggle .lines {
        display: block;
        height: 3px;
        width: 100%;
        background: #7ccbfc;
        border-radius: 1px;
        box-shadow: 0 8px 0 #7ccbfc, 0 16px 0 #7ccbfc;
        margin-top: 2px;
    }
</style>

<header class="header-wrapper">
    <div class="header-top-banner">
        <span>Tải ứng dụng Cinestar Cinemas. Tra cứu lịch chiếu và đặt vé siêu nhanh</span>
        <a href="#" class="btn-open">Mở</a>
    </div>

    <div class="container">
        <div class="header-main">
            <a href="{{ route('home') }}" class="logo" title="CinePass">
                <span class="logo-text"><span class="logo-accent">CINE</span><span class="logo-rest">PASS</span></span>
            </a>

            <div class="header-right-group">
                <a href="{{ route('movies.now-showing') }}" class="btn-ticket">🎫 ĐẶT VÉ NGAY</a>
                <a href="#" class="btn-combo">🍿 ĐẶT BẮP NƯỚC</a>

                @if(count($headerRaps ?? []) > 1)
                    <form class="cp-header-rap-form" method="post" action="{{ route('cinema.select') }}">
                        @csrf
                        <label for="header_rap_id">Rạp</label>
                        <select name="rap_id" id="header_rap_id" onchange="this.form.submit()" title="Chọn chi nhánh">
                            @foreach($headerRaps as $r)
                                <option value="{{ $r->id }}" @selected(isset($selectedRap) && (int) $selectedRap->id === (int) $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @elseif(count($headerRaps ?? []) === 1)
                    <span class="cp-header-rap-pill" title="Chi nhánh">{{ $headerRaps[0]->name }}</span>
                @endif

                <div class="search-box-wrap">
                    <form action="{{ route('movies.index') }}" method="get" style="margin:0;">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm phim, rạp">
                        <i class="fa fa-search"></i>
                    </form>
                </div>

                <div class="control-panel">
                    @if($user)
                        <a href="{{ route('account.login') }}" class="user-login">👤 {{ $user['name'] ?? 'Khách' }}</a>
                    @else
                        <a href="{{ route('account.login') }}" class="user-login">👤 Đăng nhập</a>
                    @endif
                </div>

                <div class="lang-select">
                    <img src="https://flagcdn.com/w20/vn.png" width="20" alt="VN"> VN ▾
                </div>
            </div>
        </div>

        <nav id="navigation-box">
            <a href="#" id="navigation-toggle">
                <span class="menu-icon">
                    <span class="icon-toggle" role="button" aria-label="Toggle Navigation">
                        <span class="lines"></span>
                    </span>
                </span>
            </a>

            <ul id="navigation">
                <li><a href="{{ route('home') }}">Trang chủ</a></li>
                <li>
                    <span class="sub-nav-toggle plus"></span>
                    <a href="{{ route('movies.index', ['page' => 1]) }}">Phim</a>
                    <ul>
                        <li><a href="{{ route('movies.now-showing') }}">Tất cả Phim</a></li>
                    </ul>
                </li>
                <li>
                    <span class="sub-nav-toggle plus"></span>
                    <a href="#">Thể loại</a>
                    <ul>
                        @foreach(($navGenres ?? []) as $loaip)
                            <li><a href="{{ route('movies.by-genre', ['genre' => $loaip->id]) }}">{{ $loaip->name }}</a></li>
                        @endforeach
                    </ul>
                </li>
                <li><a href="{{ route('pages.cinemas') }}">Rạp chiếu</a></li>
                <li><a href="{{ route('pages.contact') }}">Liên hệ</a></li>
                <li><a href="{{ route('pages.news') }}">Tin tức</a></li>
            </ul>
        </nav>
    </div>
</header>
