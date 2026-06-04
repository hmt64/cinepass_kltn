@extends('layouts.site')

@section('title', 'Danh sách phim')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner cp-page__inner--movie-grid">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">
                    @if(!empty($genreName))
                        Thể loại: {{ $genreName }}
                    @else
                        Danh sách phim
                    @endif
                </h1>
            </header>

            <form class="cp-toolbar" method="get" action="{{ route('movies.index') }}">
                <div class="cp-search-group">
                    <input type="text" name="q" value="{{ $keyword }}" placeholder="Tìm theo tên phim" class="cp-input movies-page-search" autocomplete="off">
                    <select name="genre" class="cp-input">
                        <option value="0">— Chọn thể loại —</option>
                        @foreach($genres as $g)
                            <option value="{{ $g->id }}" @selected((int) $genreId === (int) $g->id)>{{ $g->name }}</option>
                        @endforeach
                    </select>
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
                    @if($page > 1)
                        <a class="cp-pagination__link" href="{{ route('movies.index', ['page' => $page - 1]) }}">← Trang trước</a>
                    @else
                        <span class="cp-pagination__disabled">← Trang trước</span>
                    @endif
                    <span class="cp-pagination__current">Trang {{ $page }} / {{ $lastPage }}</span>
                    @if($page < $lastPage)
                        <a class="cp-pagination__link" href="{{ route('movies.index', ['page' => $page + 1]) }}">Trang sau →</a>
                    @else
                        <span class="cp-pagination__disabled">Trang sau →</span>
                    @endif
                </nav>
            @endif
        </div>
    </div>
@endsection
