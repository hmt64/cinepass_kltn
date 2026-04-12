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
                <div class="cp-news-list">
                    @foreach($articles as $article)
                        <article class="cp-news-item">
                            <header class="cp-news-item__head">
                                <h2 class="cp-news-item__title">
                                    <span class="cp-news-item__title-text">{{ $article->tieu_de }}</span>
                                </h2>
                                @if(!empty($article->created_at))
                                    <time class="cp-news-item__date" datetime="{{ $article->created_at }}">{{ $article->created_at }}</time>
                                @endif
                            </header>
                            @if(!empty($article->trich_dan))
                                <p class="cp-news-item__excerpt">{{ $article->trich_dan }}</p>
                            @endif
                            <div class="cp-news-item__body">
                                {!! nl2br(e($article->noi_dung)) !!}
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
