<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CinepassDataService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private CinepassDataService $data
    ) {}
    public function contact(): View
    {
        return view('site.pages.contact');
    }

    public function cinemas(): View
    {
        return view('site.pages.cinemas');
    }

    public function news(): View
    {
        return view('site.pages.news', [
            'articles' => $this->data->newsArticles(),
            'newWithinDays' => max(1, (int) config('cinepass.news_new_within_days', 3)),
        ]);
    }

    public function newsShow(int $article): View
    {
        $row = $this->data->newsArticle($article);
        abort_if($row === null, 404);

        return view('site.pages.news-show', [
            'article' => $row,
            'newWithinDays' => max(1, (int) config('cinepass.news_new_within_days', 3)),
        ]);
    }
}
