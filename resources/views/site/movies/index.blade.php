@extends('layouts.site')

@section('title', 'Danh sách phim')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">
                    @if(!empty($genreName))
                        Thể loại: {{ $genreName }}
                    @else
                        Danh sách phim
                    @endif
                </h1>
                @if(!empty($genreName))
                    <p class="cp-hero-sub">Lọc theo thể loại — có thể kết hợp ô tìm kiếm</p>
                @else
                    <p class="cp-hero-sub">Tìm theo tên hoặc chuyển trang để xem thêm</p>
                @endif
            </header>

            <form class="cp-toolbar" method="get" action="{{ $genreId > 0 ? route('movies.by-genre', ['genre' => $genreId]) : route('movies.index') }}">
                <div class="cp-search-group">
                    <input type="text" name="q" value="{{ $keyword }}" placeholder="Tìm theo tên phim" class="cp-input movies-page-search" autocomplete="off">
                    <button type="submit" class="cp-btn cp-btn--primary">Tìm</button>
                </div>
            </form>

            <div class="cp-movie-grid">
                @forelse($movies as $m)
                    <a href="{{ route('movies.show', ['movie' => $m->id]) }}" class="cp-movie-card">
                        <img class="cp-movie-card__poster" src="{{ asset('site/imgavt/'.$m->img) }}" alt="{{ $m->tieu_de }}" loading="lazy">
                        <div class="cp-movie-card__body">
                            <p class="cp-movie-card__title">{{ $m->tieu_de }}</p>
                        </div>
                    </a>
                @empty
                    <p class="cp-empty">Chưa có phim phù hợp.</p>
                @endforelse
            </div>

            @if($genreId === 0 && $keyword === '')
                <nav class="cp-pagination" aria-label="Phân trang">
                    <a class="cp-pagination__link" href="{{ route('movies.index', ['page' => max(1, $page - 1)]) }}">← Trang trước</a>
                    <span class="cp-pagination__current">Trang {{ $page }}</span>
                    <a class="cp-pagination__link" href="{{ route('movies.index', ['page' => $page + 1]) }}">Trang sau →</a>
                </nav>
            @endif
        </div>
    </div>
@endsection
