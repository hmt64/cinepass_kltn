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

        if ($keyword !== '' || $genreId > 0) {
            $movies = $this->data->searchMovies($keyword, $genreId);
            $lastPage = 1;
        } else {
            $total = $this->data->countAllMovies();
            $movies = $this->data->paginatedMovies($page, $perPage);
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

    public function nowShowing(): View
    {
        return view('site.movies.list', [
            'title' => 'Phim đang chiếu',
            'movies' => $this->data->nowShowingMovies(),
        ]);
    }

    public function comingSoon(): View
    {
        return view('site.movies.list', [
            'title' => 'Phim sắp chiếu',
            'movies' => $this->data->comingSoonMovies(),
        ]);
    }

    public function byGenre(Request $request, int $genre): View
    {
        $keyword = (string) $request->input('q', '');

        return view('site.movies.index', [
            'movies' => $this->data->searchMovies($keyword, $genre),
            'keyword' => $keyword,
            'genreId' => $genre,
            'page' => 1,
            'genreName' => $this->data->genreName($genre),
        ]);
    }

    public function show(int $movie): View
    {
        $row = $this->data->movie($movie);
        abort_if($row === null, 404);

        return view('site.movies.show', ['movie' => $row]);
    }
}
