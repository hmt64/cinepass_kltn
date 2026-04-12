@extends('layouts.site')

@section('title', 'Tin tức')

@section('content')
    <div class="cp-page cp-page--news">
        <div class="container cp-page__inner cp-page__inner--news">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">Tin tức &amp; khuyến mãi</h1>
            </header>

            @if(count($articles) === 0)
                <div class="cp-news-empty">
                    <p>Chưa có tin tức.</p>
                </div>
            @else
                <div class="cp-news-feed">
                    @foreach($articles as $article)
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
                        <a href="{{ route('pages.news.show', ['article' => $article->id]) }}" class="cp-news-card{{ $isNew ? ' cp-news-card--new' : '' }}">
                            <div class="cp-news-card__media">
                                @if(! empty($article->img))
                                    <img src="{{ asset('site/imgnews/'.$article->img) }}" alt="" class="cp-news-card__img" loading="lazy">
                                @else
                                    <div class="cp-news-card__placeholder" aria-hidden="true"></div>
                                @endif
                                @if($isNew)
                                    <span class="cp-news-card__badge">Mới</span>
                                @endif
                            </div>
                            <div class="cp-news-card__body">
                                <h2 class="cp-news-card__title">{{ $article->tieu_de }}</h2>
                                @if(! empty($article->created_at))
                                    <time class="cp-news-card__date" datetime="{{ $article->created_at }}">{{ $article->created_at }}</time>
                                @endif
                                @if(! empty($article->trich_dan))
                                    <p class="cp-news-card__excerpt">{{ $article->trich_dan }}</p>
                                @else
                                    <p class="cp-news-card__excerpt cp-news-card__excerpt--muted">Xem chi tiết</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
