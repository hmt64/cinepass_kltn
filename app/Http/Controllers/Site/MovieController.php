<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\MovieService;
use App\Services\Site\RapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function __construct(
        private RapService $raps,
        private MovieService $movies,
    ) {}

    public function index(Request $request): View
    {
        $page = max(1, (int) $request->query('page', 1));
        $keyword = (string) $request->input('q', '');
        $genreId = (int) $request->query('genre', 0);
        $perPage = 8;
        $rap = $this->raps->resolveSelected($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        if ($keyword !== '' || $genreId > 0) {
            $movies = $this->movies->search($keyword, $genreId, $rapId);
            $lastPage = 1;
        } else {
            $total = $this->movies->countAll($rapId);
            $movies = $this->movies->paginated($page, $perPage, $rapId);
            $lastPage = max(1, (int) ceil($total / $perPage));
        }

        return view('site.movies.index', [
            'movies' => $movies,
            'keyword' => $keyword,
            'genreId' => $genreId,
            'genres' => $this->movies->allGenres(),
            'page' => $page,
            'lastPage' => $lastPage,
            'genreName' => $genreId > 0 ? $this->movies->genreName($genreId) : null,
        ]);
    }

    public function nowShowing(Request $request): View
    {
        $rap = $this->raps->resolveSelected($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        return view('site.movies.list', [
            'title' => 'Phim đang chiếu',
            'movies' => $this->movies->nowShowingMovies($rapId),
            'selectedRap' => $rap,
        ]);
    }

    public function comingSoon(): View
    {
        return view('site.movies.list', [
            'title' => 'Phim sắp chiếu',
            'movies' => $this->movies->comingSoonMovies(),
        ]);
    }

    public function byGenre(Request $request, int $genre): View
    {
        $keyword = (string) $request->input('q', '');
        $rap = $this->raps->resolveSelected($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        return view('site.movies.index', [
            'movies' => $this->movies->search($keyword, $genre, $rapId),
            'keyword' => $keyword,
            'genreId' => $genre,
            'genres' => $this->movies->allGenres(),
            'page' => 1,
            'lastPage' => 1,
            'genreName' => $this->movies->genreName($genre),
        ]);
    }

    public function show(Request $request, int $movie): View
    {
        $row = $this->movies->find($movie);
        abort_if($row === null, 404);
        $rap = $this->raps->resolveSelected($request);
        $rapId = $rap !== null ? (int) $rap->id : null;
        $canBook = ! $this->raps->lichchieuUsesRapBranch()
            || $rapId === null
            || $this->movies->movieHasFutureScheduleAtRap($movie, $rapId);

        return view('site.movies.show', [
            'movie' => $row,
            'canBook' => $canBook,
            'selectedRap' => $rap,
        ]);
    }
}
