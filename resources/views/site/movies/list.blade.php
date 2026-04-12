@extends('layouts.site')

@section('title', $title)

@section('content')
    <section class="container" style="background:#0f172a;color:#fff;padding:40px 15px;min-height:60vh;">
        <h1 style="font-family:Oswald,sans-serif;color:#e2ea3c;margin-bottom:24px;">{{ $title }}</h1>
        <div style="display:flex;flex-wrap:wrap;gap:20px;">
            @forelse($movies as $m)
                <a href="{{ route('movies.show', ['movie' => $m->id]) }}" style="width:180px;text-decoration:none;color:#fff;">
                    <img src="{{ asset('site/imgavt/'.$m->img) }}" alt="{{ $m->tieu_de }}" style="width:100%;height:260px;object-fit:cover;border-radius:8px;">
                    <p class="movie-grid__title" style="margin-top:10px;font-weight:600;">{{ $m->tieu_de }}</p>
                </a>
            @empty
                <p class="movie-grid__empty">Chưa có dữ liệu.</p>
            @endforelse
        </div>
    </section>
@endsection

@push('styles')
<style>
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
</style>
@endpush
