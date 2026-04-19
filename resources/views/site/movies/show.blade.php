@extends('layouts.site')

@section('title', $movie->tieu_de)

@section('content')
    <div class="cp-movie-detail">
        <h2 class="cp-section-title">Chi tiết phim</h2>
        <div class="cp-detail-layout">
            <div class="cp-detail-poster">
                <img src="{{ asset('site/imgavt/'.$movie->img) }}" alt="{{ $movie->tieu_de }}">
            </div>
            <div class="cp-detail-main">
                <h1 class="cp-movie-title-xl">{{ $movie->tieu_de }}</h1>
                <div class="cp-meta-row">
                    <i class="fa-solid fa-clock" style="color:#facc15;"></i>
                    {{ $movie->thoi_luong_phim }} phút
                    <span class="cp-badge-age">T{{ $movie->gia_han_tuoi }}</span>
                </div>
                <div class="cp-meta-row"><strong>Quốc gia</strong> {{ $movie->quoc_gia }}</div>
                <div class="cp-meta-row"><strong>Phát hành</strong> {{ $movie->date_phat_hanh }}</div>
                <div class="cp-meta-row"><strong>Thể loại</strong> {{ $movie->name }}</div>
                <div class="cp-meta-row"><strong>Đạo diễn</strong> {{ $movie->daodien }}</div>
                <div class="cp-meta-row"><strong>Diễn viên</strong> {{ $movie->dienvien }}</div>
                @php
                    $bookParams = ['movie' => $movie->id];
                    if (! empty($selectedRap)) {
                        $bookParams['rap_id'] = $selectedRap->id;
                    }
                @endphp
                @if($canBook ?? true)
                    <a href="{{ route('booking.schedule', $bookParams) }}" class="cp-btn-book">
                        <i class="fa-solid fa-ticket"></i> Đặt vé ngay
                    </a>
                @else
                    <p class="cp-hint" style="font-style:normal;margin:0;color:#fca5a5;">
                        Phim chưa có lịch chiếu sắp tới tại rạp bạn đang chọn. Đổi chi nhánh ở header hoặc trang <a href="{{ route('pages.cinemas') }}" style="color:#facc15;">Rạp chiếu</a>.
                    </p>
                @endif
            </div>
        </div>

        <h2 class="cp-section-title">Mô tả phim</h2>
        <div class="cp-prose">{!! $movie->mo_ta !!}</div>

        @php
            $trailerHtml = \App\Support\TrailerEmbed::html($movie->link_trailer ?? null);
        @endphp
        @if($trailerHtml !== '')
            <h2 class="cp-section-title">Trailer</h2>
            <div class="cp-trailer-wrap">{!! $trailerHtml !!}</div>
        @endif
    </div>
@endsection
