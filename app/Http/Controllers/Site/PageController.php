<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\NewsService;
use App\Services\Site\RapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private RapService $raps,
        private NewsService $news,
    ) {}

    public function contact(): View
    {
        return view('site.pages.contact');
    }

    public function cinemas(Request $request): View
    {
        return view('site.pages.cinemas', [
            'raps' => $this->raps->allPublic(),
            'selectedRap' => $this->raps->resolveSelected($request),
        ]);
    }

    public function selectCinema(Request $request): RedirectResponse
    {
        if (! Schema::hasTable('rapchieu')) {
            return redirect()->back();
        }
        $data = $request->validate([
            'rap_id' => ['required', 'integer', 'exists:rapchieu,id'],
        ]);
        $this->raps->setSelectedId($request, (int) $data['rap_id']);

        return redirect()->back();
    }

    public function news(): View
    {
        return view('site.pages.news', [
            'articles' => $this->news->listArticles(),
            'newWithinDays' => max(1, (int) config('cinepass.news_new_within_days', 3)),
        ]);
    }

    public function newsShow(int $article): View
    {
        $row = $this->news->find($article);
        abort_if($row === null, 404);

        return view('site.pages.news-show', [
            'article' => $row,
            'newWithinDays' => max(1, (int) config('cinepass.news_new_within_days', 3)),
        ]);
    }
}
