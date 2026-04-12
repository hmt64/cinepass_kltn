@extends('layouts.site')

@section('title', $movie->tieu_de)

@section('content')
    <section class="container movie-details-section" style="max-width:1100px;margin:0 auto;padding:20px 15px;">
        <h2 class="page-heading-custom">Chi tiết phim</h2>
        <div class="movie-info-wrapper" style="display:flex;flex-wrap:wrap;gap:24px;">
            <div style="flex:0 0 240px;">
                <div class="poster-box">
                    <img src="{{ asset('site/imgavt/'.$movie->img) }}" alt="{{ $movie->tieu_de }}">
                </div>
            </div>
            <div style="flex:1;min-width:260px;">
                <h1 class="movie-title-main">{{ $movie->tieu_de }}</h1>
                <div class="detail-row"><i class="fa-solid fa-clock" style="color:#e2ea3c;"></i> {{ $movie->thoi_luong_phim }} Phút
                    <span style="background:#e50914;color:#fff;padding:2px 8px;border-radius:4px;font-size:12px;margin-left:10px;">T{{ $movie->gia_han_tuoi }}</span>
                </div>
                <div class="detail-row"><strong>Quốc Gia:</strong> {{ $movie->quoc_gia }}</div>
                <div class="detail-row"><strong>Năm / Phát Hành:</strong> {{ $movie->date_phat_hanh }}</div>
                <div class="detail-row"><strong>Thể Loại:</strong> {{ $movie->name }}</div>
                <div class="detail-row"><strong>Đạo Diễn:</strong> {{ $movie->daodien }}</div>
                <div class="detail-row"><strong>Diễn Viên:</strong> {{ $movie->dienvien }}</div>
                <a href="{{ route('booking.schedule', ['movie' => $movie->id]) }}" class="btn-booking-custom"><i class="fa-solid fa-ticket"></i> Đặt vé ngay</a>
            </div>
        </div>
        <h2 class="page-heading-custom">Mô Tả Phim</h2>
        <div class="movie-desc-box">{!! $movie->mo_ta !!}</div>
        <h2 class="page-heading-custom">Trailer</h2>
        <div class="trailer-box">{!! $movie->link_trailer !!}</div>
    </section>
@endsection

@push('styles')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Roboto:wght@400;500;700&display=swap');
    body, .movie-details-section { background-color: #0f172a !important; color: #fff !important; font-family: Roboto, sans-serif; }
    .page-heading-custom { font-family: Oswald, sans-serif; color: #e2ea3c; font-size: 28px; text-transform: uppercase; border-bottom: 2px solid #322b62; padding-bottom: 10px; margin: 40px 0 25px; }
    .movie-info-wrapper { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; padding: 30px; margin-bottom: 40px; }
    .poster-box { position: relative; border-radius: 8px; overflow: hidden; }
    .poster-box img { width: 100%; display: block; }
    .movie-title-main { font-family: Oswald, sans-serif; font-size: 32px; text-transform: uppercase; margin-bottom: 15px; }
    .detail-row { font-size: 16px; margin-bottom: 12px; color: #ccc; }
    .detail-row strong { color: #e2ea3c; min-width: 140px; display: inline-block; }
    .btn-booking-custom { display: inline-block; background: #e2ea3c; color: #0f172a; font-weight: bold; text-transform: uppercase; padding: 12px 40px; border-radius: 30px; text-decoration: none !important; margin-top: 20px; }
    .movie-desc-box { color: #ccc; line-height: 1.8; padding: 25px; border-radius: 8px; border-left: 4px solid #322b62; background: rgba(255,255,255,0.02); }
    .trailer-box { background: #000; padding: 20px; border-radius: 12px; text-align: center; }
    .trailer-box iframe { max-width: 100%; border-radius: 8px; }
</style>
@endpush
