@extends('layouts.site')

@section('title', 'Danh sách phim')

@section('content')
    <section class="container" style="background:#0f172a;color:#fff;padding:40px 15px;min-height:60vh;">
        <h1 style="font-family:Oswald,sans-serif;color:#e2ea3c;margin-bottom:24px;">
            @if(!empty($genreName))
                Thể loại: {{ $genreName }}
            @else
                Danh sách phim
            @endif
        </h1>
        <form method="get" action="{{ $genreId > 0 ? route('movies.by-genre', ['genre' => $genreId]) : route('movies.index') }}" style="margin-bottom:24px;display:flex;gap:10px;flex-wrap:wrap;">
            <input type="text" name="q" value="{{ $keyword }}" placeholder="Tìm theo tên phim" class="movies-page-search" style="padding:10px 14px;border-radius:6px;border:1px solid #cbd5e1;min-width:220px;color:#111827;background-color:#fff;caret-color:#111827;">
            <button type="submit" class="btn-ticket" style="border:none;cursor:pointer;">Tìm</button>
        </form>
        <div style="display:flex;flex-wrap:wrap;gap:20px;">
            @forelse($movies as $m)
                <a href="{{ route('movies.show', ['movie' => $m->id]) }}" style="width:180px;text-decoration:none;color:#fff;">
                    <img src="{{ asset('site/imgavt/'.$m->img) }}" alt="{{ $m->tieu_de }}" style="width:100%;height:260px;object-fit:cover;border-radius:8px;">
                    <p class="movie-grid__title" style="margin-top:10px;font-weight:600;">{{ $m->tieu_de }}</p>
                </a>
            @empty
                <p class="movie-grid__empty">Chưa có phim phù hợp.</p>
            @endforelse
        </div>
        @if($genreId === 0 && $keyword === '')
            <div style="margin-top:30px;">
                <a href="{{ route('movies.index', ['page' => max(1, $page - 1)]) }}" style="color:#e2ea3c;margin-right:15px;">← Trang trước</a>
                <span>Trang {{ $page }}</span>
                <a href="{{ route('movies.index', ['page' => $page + 1]) }}" style="color:#e2ea3c;margin-left:15px;">Trang sau →</a>
            </div>
        @endif
    </section>
@endsection

@push('styles')
<style>
    /* dv.css: p { font-size: 1.2vw } làm tên phim trong card quá to trên màn rộng */
    .movie-grid__title {
        font-family: Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 14px !important;
        line-height: 1.35 !important;
        color: rgba(255, 255, 255, 0.95) !important;
        max-width: 180px;
        margin-top: 10px !important;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .movie-grid__empty {
        font-size: 16px !important;
        line-height: 1.5 !important;
    }
    .movies-page-search::placeholder {
        color: #64748b;
    }
    .movies-page-search:-webkit-autofill,
    .movies-page-search:-webkit-autofill:hover,
    .movies-page-search:-webkit-autofill:focus {
        -webkit-text-fill-color: #111827 !important;
        -webkit-box-shadow: 0 0 0 1000px #fff inset !important;
        box-shadow: 0 0 0 1000px #fff inset !important;
        transition: background-color 5000s ease-out 0s;
    }
</style>
@endpush
