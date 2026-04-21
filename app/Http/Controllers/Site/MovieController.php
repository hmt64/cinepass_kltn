<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CinepassDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function __construct(
        private CinepassDataService $data
    ) {}

    public function index(Request $request): View
    {
        $page = max(1, (int) $request->query('page', 1));
        $keyword = (string) $request->input('q', '');
        $genreId = (int) $request->query('genre', 0);
        $perPage = 8;
        $rap = $this->data->resolveSelectedRap($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        if ($keyword !== '' || $genreId > 0) {
            $movies = $this->data->searchMovies($keyword, $genreId, $rapId);
            $lastPage = 1;
        } else {
            $total = $this->data->countAllMovies($rapId);
            $movies = $this->data->paginatedMovies($page, $perPage, $rapId);
            $lastPage = max(1, (int) ceil($total / $perPage));
        }

        return view('site.movies.index', [
            'movies' => $movies,
            'keyword' => $keyword,
            'genreId' => $genreId,
            'page' => $page,
            'lastPage' => $lastPage,
            'genreName' => $genreId > 0 ? $this->data->genreName($genreId) : null,
        ]);
    }

    public function nowShowing(Request $request): View
    {
        $rap = $this->data->resolveSelectedRap($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        return view('site.movies.list', [
            'title' => __('site.nav_now_showing'),
            'movies' => $this->data->nowShowingMovies($rapId),
            'selectedRap' => $rap,
        ]);
    }

    public function comingSoon(): View
    {
        return view('site.movies.list', [
            'title' => __('site.list_coming_soon_title'),
            'movies' => $this->data->comingSoonMovies(),
        ]);
    }

    public function byGenre(Request $request, int $genre): View
    {
        $keyword = (string) $request->input('q', '');
        $rap = $this->data->resolveSelectedRap($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        return view('site.movies.index', [
            'movies' => $this->data->searchMovies($keyword, $genre, $rapId),
            'keyword' => $keyword,
            'genreId' => $genre,
            'page' => 1,
            'genreName' => $this->data->genreName($genre),
        ]);
    }

    public function show(Request $request, int $movie): View
    {
        $row = $this->data->movie($movie);
        abort_if($row === null, 404);
        $rap = $this->data->resolveSelectedRap($request);
        $rapId = $rap !== null ? (int) $rap->id : null;
        $canBook = ! $this->data->lichchieuUsesRapBranch()
            || $rapId === null
            || $this->data->movieHasFutureScheduleAtRap($movie, $rapId);

        return view('site.movies.show', [
            'movie' => $row,
            'canBook' => $canBook,
            'selectedRap' => $rap,
        ]);
    }
}
