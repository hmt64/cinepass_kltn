@extends('layouts.site')

@section('title', 'Trang chủ')

@section('content')
    @if($errors->has('booking'))
        <div class="container" style="padding-top:1rem;">
            <p class="cp-alert">{{ $errors->first('booking') }}</p>
        </div>
    @endif
    @include('partials.banner')

    <section class="container-fluid" style="background-color: #0f172a; padding: 0; margin: 0;">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Roboto:wght@300;400;700&display=swap');
            .movie-main-container { font-family: Roboto, sans-serif; color: #fff; padding: 60px 0; max-width: 1300px; margin: 0 auto; }
            .section-header-title { text-align: center; font-family: Oswald, sans-serif; font-size: 38px; text-transform: uppercase; margin-bottom: 50px; letter-spacing: 2px; }
            .movie-flex-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 30px; padding: 0 20px; }
            .movie-card-item { position: relative; width: 230px; height: 350px; border-radius: 10px; overflow: hidden; background: #000; box-shadow: 0 10px 30px rgba(0,0,0,0.5); cursor: pointer; }
            .movie-card-item img { width: 100%; height: 100%; object-fit: cover; display: block; transition: all 0.5s ease; }
            .movie-card-item:hover img { filter: blur(5px) brightness(0.2); transform: scale(1.1); }
            .badges-pos { position: absolute; top: 12px; left: 12px; z-index: 5; display: flex; font-family: Oswald, sans-serif; font-weight: 700; }
            .b-2d { background: #ffb700; color: #000; padding: 3px 8px; border-radius: 4px 0 0 4px; font-size: 14px; }
            .b-age { background: #e50914; color: #fff; padding: 3px 8px; border-radius: 0 4px 4px 0; font-size: 14px; }
            .movie-info-overlay {
                position: absolute; inset: 0; padding: 30px 20px; display: flex; flex-direction: column; justify-content: flex-start; align-items: flex-start;
                background: rgba(0,0,0,0.4); opacity: 0; visibility: hidden; transition: all 0.4s ease; z-index: 10;
            }
            .movie-card-item:hover .movie-info-overlay { opacity: 1; visibility: visible; }
            .movie-info-overlay h3 { font-family: Oswald, sans-serif; font-size: 20px; color: #fff; text-transform: uppercase; margin-bottom: 20px; width: 100%; border-bottom: 1px solid rgba(255,183,0,0.6); padding-bottom: 10px; text-align: left; }
            .info-detail-row { display: flex; align-items: center; margin-bottom: 15px; font-size: 16px; color: #f3f4f6; width: 100%; }
            .info-detail-row i { width: 30px; color: #ffb700; font-size: 18px; }
            .btn-buy-now-custom { margin-top: auto; width: 100%; background: #ffb700; color: #000; text-align: center; padding: 10px 0; text-decoration: none !important; font-weight: 700; text-transform: uppercase; border-radius: 5px; font-size: 15px; }
            .upcoming-section { background: #111827; padding: 60px 0; position: relative; }
            .slider-box { overflow: hidden; margin: 0 60px; }
            .slider-row { display: flex; transition: transform 0.5s ease; }
            .slider-item {
                flex: 0 0 25%;
                max-width: 25%;
                padding: 0 15px;
                box-sizing: border-box;
                display: flex;
                flex-direction: column;
                align-items: center;
            }
            .release-text {
                text-align: center !important;
                color: #ffb700;
                font-weight: 700;
                font-size: 15px;
                margin-top: 15px;
                width: 100%;
                max-width: 230px;
                margin-left: auto;
                margin-right: auto;
                line-height: 1.45;
            }
            .title-bottom {
                text-align: center !important;
                margin-top: 8px;
                font-weight: 700;
                text-transform: uppercase;
                font-size: 17px;
                width: 100%;
                max-width: 230px;
                margin-left: auto;
                margin-right: auto;
                line-height: 1.35;
                word-wrap: break-word;
            }
            .title-bottom a {
                color: #fff;
                text-decoration: none;
                display: inline-block;
                text-align: center !important;
            }
            .nav-btn { position: absolute; top: 50%; transform: translateY(-50%); width: 45px; height: 45px; background: rgba(255,255,255,0.1); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 20; font-size: 20px; }
            .nav-l { left: 20px; } .nav-r { right: 20px; }
            @media (max-width: 768px) {
                .slider-item { flex: 0 0 50%; max-width: 50%; }
                .movie-card-item { width: 170px; height: 260px; }
                .release-text,
                .title-bottom { max-width: 170px; }
            }
        </style>

        <div class="movie-main-container">
            <h2 class="section-header-title">Phim Đang Chiếu</h2>
            <div class="movie-flex-grid">
                @foreach($hotMovies as $hot)
                    @php
                        $linkp = route('movies.show', ['movie' => $hot->id]);
                        $hinh = asset('site/imgavt/'.$hot->img);
                        $ten_phim = $hot->tieu_de ?? 'Đang cập nhật';
                        $theloai = $hot->name ?? 'Đang cập nhật';
                        $phut = $hot->thoi_luong_phim ?? '120';
                        $quocgia = $hot->quoc_gia ?? 'Việt Nam';
                    @endphp
                    <div class="movie-card-item" onclick="location.href='{{ $linkp }}'">
                        <div class="badges-pos">
                            <div class="b-2d">2D</div>
                            <div class="b-age">T{{ $hot->gia_han_tuoi ?? '18' }}</div>
                        </div>
                        <img src="{{ $hinh }}" alt="{{ $ten_phim }}">
                        <div class="movie-info-overlay">
                            <h3>{{ $ten_phim }}</h3>
                            <div class="info-detail-row"><i class="fa-solid fa-tags"></i><span>{{ $theloai }}</span></div>
                            <div class="info-detail-row"><i class="fa-solid fa-clock"></i><span>{{ $phut }} Phút</span></div>
                            <div class="info-detail-row"><i class="fa-solid fa-earth-americas"></i><span>{{ $quocgia }}</span></div>
                            <div class="info-detail-row"><i class="fa-solid fa-closed-captioning"></i><span>Phụ Đề</span></div>
                            <a href="{{ $linkp }}" class="btn-buy-now-custom">Mua Vé Ngay</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="upcoming-section">
            <h2 class="section-header-title">Phim Sắp Chiếu</h2>
            <div class="nav-btn nav-l" onclick="moveSlide(-1)"><i class="fa-solid fa-chevron-left"></i></div>
            <div class="nav-btn nav-r" onclick="moveSlide(1)"><i class="fa-solid fa-chevron-right"></i></div>
            <div class="slider-box">
                <div class="slider-row" id="sliderRow">
                    @foreach($comingSoonMovies as $phim)
                        @php
                            $linkp = route('movies.show', ['movie' => $phim->id]);
                            $hinh = asset('site/imgavt/'.$phim->img);
                            $ten_phim_sc = $phim->tieu_de ?? 'Đang cập nhật';
                            $date = $phim->date_phat_hanh ?? '';
                        @endphp
                        <div class="slider-item">
                            <div class="movie-card-item" onclick="location.href='{{ $linkp }}'">
                                <img src="{{ $hinh }}" alt="{{ $ten_phim_sc }}">
                                <div class="movie-info-overlay">
                                    <h3>{{ $ten_phim_sc }}</h3>
                                    <a href="{{ $linkp }}" class="btn-buy-now-custom">Xem Chi Tiết</a>
                                </div>
                            </div>
                            <div class="release-text">Khởi chiếu: {{ $date }}</div>
                            <div class="title-bottom"><a href="{{ $linkp }}">{{ $ten_phim_sc }} (P)</a></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <script>
            const sliderRow = document.getElementById('sliderRow');
            const items = document.querySelectorAll('.slider-item');
            let itemsPerSlide = window.innerWidth <= 768 ? 2 : 4;
            let totalPages = Math.max(1, Math.ceil(items.length / itemsPerSlide));
            let currentPage = 0;
            function moveSlide(dir) {
                currentPage = (currentPage + dir + totalPages) % totalPages;
                sliderRow.style.transform = `translateX(-${currentPage * 100}%)`;
            }
        </script>
    </section>
@endsection
