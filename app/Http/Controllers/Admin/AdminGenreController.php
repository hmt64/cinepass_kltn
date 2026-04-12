<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminGenreController extends Controller
{
    public function __construct(
        private AdminDataService $admin
    ) {}

    public function index(): View
    {
        return view('admin.genres.index', [
            'genres' => $this->admin->allGenres(),
        ]);
    }

    public function create(): View
    {
        return view('admin.genres.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $this->admin->insertGenre(trim($data['name']));

        return redirect()->route('admin.genres.index')->with('ok', 'Đã thêm thể loại.');
    }

    public function edit(int $genre): View
    {
        $row = $this->admin->genre($genre);
        abort_if($row === null, 404);

        return view('admin.genres.edit', ['genre' => $row]);
    }

    public function update(Request $request, int $genre): RedirectResponse
    {
        $row = $this->admin->genre($genre);
        abort_if($row === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $this->admin->updateGenre($genre, trim($data['name']));

        return redirect()->route('admin.genres.index')->with('ok', 'Đã cập nhật thể loại.');
    }

    public function destroy(int $genre): RedirectResponse
    {
        if ($this->admin->countMoviesInGenre($genre) > 0) {
            return redirect()->route('admin.genres.index')->withErrors(['del' => 'Không xóa được: còn phim thuộc thể loại này.']);
        }

        $this->admin->deleteGenre($genre);

        return redirect()->route('admin.genres.index')->with('ok', 'Đã xóa thể loại.');
    }
}
