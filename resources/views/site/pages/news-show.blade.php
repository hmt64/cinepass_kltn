@extends('layouts.site')

@section('title', $article->tieu_de)

@section('content')
    @php
        $isNew = false;
        if (! empty($article->created_at)) {
            try {
                $isNew = \Carbon\Carbon::parse($article->created_at)->greaterThanOrEqualTo(now()->subDays($newWithinDays));
            } catch (\Throwable $e) {
                $isNew = false;
            }
        }
    @endphp
    <div class="cp-page cp-page--news cp-page--news-detail">
        <div class="container cp-page__inner cp-page__inner--news-detail">
            <nav class="cp-news-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('pages.news') }}">Tin tức</a>
                <span class="cp-news-breadcrumb__sep" aria-hidden="true">/</span>
                <span class="cp-news-breadcrumb__current">Chi tiết</span>
            </nav>

            <article class="cp-news-article">
                <header class="cp-news-article__head">
                    @if($isNew)
                        <span class="cp-news-article__badge">Bài mới</span>
                    @endif
                    <h1 class="cp-news-article__title">{{ $article->tieu_de }}</h1>
                    @if(! empty($article->created_at))
                        <time class="cp-news-article__date" datetime="{{ $article->created_at }}">{{ $article->created_at }}</time>
                    @endif
                    @if(! empty($article->trich_dan))
                        <p class="cp-news-article__lead">{{ $article->trich_dan }}</p>
                    @endif
                </header>

                @if(! empty($article->img))
                    <figure class="cp-news-article__figure">
                        <img src="{{ asset('site/imgnews/'.$article->img) }}" alt="" class="cp-news-article__hero" loading="lazy">
                    </figure>
                @endif

                <div class="cp-news-article__content">
                    {!! nl2br(e($article->noi_dung)) !!}
                </div>

                <p class="cp-news-article__back">
                    <a href="{{ route('pages.news') }}" class="cp-btn cp-btn--ghost">← Quay lại danh sách tin</a>
                </p>
            </article>
        </div>
    </div>
@endsection
