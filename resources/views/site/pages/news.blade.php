@extends('layouts.site')

@section('title', 'Tin tức')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">Tin tức &amp; khuyến mãi</h1>
                <p class="cp-hero-sub">Cập nhật ưu đãi và hoạt động rạp</p>
            </header>
            <article class="cp-card cp-card--article cp-card--narrow">
                <h2 style="margin-top:0;">Chào mừng đến với CinePass</h2>
                <p>Đây là khu vực tin tức rút gọn. Bạn có thể chuyển nội dung từ <code>tintuc-big.php</code> sang Blade khi cần mở rộng.</p>
            </article>
        </div>
    </div>
@endsection
