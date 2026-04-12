@extends('layouts.site')

@section('title', 'Rạp chiếu')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">Hệ thống rạp</h1>
                <p class="cp-hero-sub">CinePass — trải nghiệm xem phim hiện đại</p>
            </header>
            <div class="cp-card cp-card--narrow">
                <p>Trang giới thiệu rạp. Bạn có thể bổ sung nội dung chi tiết từ mã nguồn cũ khi cần.</p>
                <ul class="cp-list-check">
                    <li>CinePass Nguyễn Văn Bảo</li>
                    <li>CinePass Parkcity Hà Nội</li>
                    <li>CinePass Quốc Thanh (TP.HCM)</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
