@extends('layouts.site')

@section('title', $title)

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner cp-page__inner--movie-grid">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">{{ $title }}</h1>
            </header>

            <div class="cp-movie-grid">
                @forelse($movies as $m)
                    <a href="{{ route('movies.show', ['movie' => $m->id]) }}" class="cp-movie-card">
                        <img class="cp-movie-card__poster" src="{{ asset('site/imgavt/'.$m->img) }}" alt="{{ $m->tieu_de }}" loading="lazy">
                        <div class="cp-movie-card__body">
                            <p class="cp-movie-card__title">{{ $m->tieu_de }}</p>
                        </div>
                    </a>
                @empty
                    <p class="cp-empty">
                        Chưa có phim phù hợp.
                        @if(isset($selectedRap) && $selectedRap)
                            Thử đổi <a href="{{ route('pages.cinemas') }}" style="color:#facc15;">chi nhánh rạp</a> hoặc thêm lịch chiếu trong admin.
                        @endif
                    </p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
