<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\GenreService;
use App\Services\Admin\MovieService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Throwable;

class AdminMovieController extends Controller
{
    public function __construct(
        private MovieService $movies,
        private GenreService $genres,
    ) {}

    public function index(Request $request): View
    {
        $ten = $request->string('ten')->toString();
        $loai = $request->string('loai')->toString();

        return view('admin.movies.index', [
            'movies' => $this->movies->list(
                $ten !== '' ? $ten : null,
                $loai !== '' ? $loai : null
            ),
            'genres' => $this->genres->all(),
            'filters' => ['ten' => $ten, 'loai' => $loai],
        ]);
    }

    public function create(): View
    {
        return view('admin.movies.create', [
            'genres' => $this->genres->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tieu_de' => ['required', 'string', 'max:500'],
            'daodien' => ['required', 'string', 'max:255'],
            'dienvien' => ['required', 'string', 'max:500'],
            'quoc_gia' => ['required', 'string', 'max:120'],
            'gia_han_tuoi' => ['required', 'string', 'max:50'],
            'thoi_luong_phim' => ['required', 'integer', 'min:1'],
            'date_phat_hanh' => ['required', 'date'],
            'id_loai' => ['required', 'integer', 'exists:loaiphim,id'],
            'mo_ta' => ['required', 'string'],
            'link_trailer' => ['nullable', 'string', 'max:500'],
            'img' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $file = $request->file('img');
        $name = $this->safeImageName($file->getClientOriginalName());
        $dir = public_path('site/imgavt');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        $file->move($dir, $name);

        $this->movies->create(
            trim($data['tieu_de']),
            trim($data['daodien']),
            trim($data['dienvien']),
            $name,
            trim($data['mo_ta']),
            $data['thoi_luong_phim'],
            trim($data['quoc_gia']),
            trim($data['gia_han_tuoi']),
            $data['date_phat_hanh'],
            (int) $data['id_loai'],
            trim((string) ($data['link_trailer'] ?? ''))
        );

        return redirect()->route('admin.movies.index')->with('ok', 'Đã thêm phim.');
    }

    public function edit(int $movie): View
    {
        $row = $this->movies->find($movie);
        abort_if($row === null, 404);

        return view('admin.movies.edit', [
            'movie' => $row,
            'genres' => $this->genres->all(),
        ]);
    }

    public function update(Request $request, int $movie): RedirectResponse
    {
        $row = $this->movies->find($movie);
        abort_if($row === null, 404);

        $data = $request->validate([
            'tieu_de' => ['required', 'string', 'max:500'],
            'daodien' => ['required', 'string', 'max:255'],
            'dienvien' => ['required', 'string', 'max:500'],
            'quoc_gia' => ['required', 'string', 'max:120'],
            'gia_han_tuoi' => ['required', 'string', 'max:50'],
            'thoi_luong_phim' => ['required', 'integer', 'min:1'],
            'date_phat_hanh' => ['required', 'date'],
            'id_loai' => ['required', 'integer', 'exists:loaiphim,id'],
            'mo_ta' => ['required', 'string'],
            'link_trailer' => ['nullable', 'string', 'max:500'],
            'img' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $newImg = null;
        if ($request->hasFile('img')) {
            $file = $request->file('img');
            $newImg = $this->safeImageName($file->getClientOriginalName());
            $dir = public_path('site/imgavt');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $file->move($dir, $newImg);
        }

        $this->movies->update(
            $movie,
            trim($data['tieu_de']),
            trim($data['daodien']),
            trim($data['dienvien']),
            $newImg,
            trim($data['mo_ta']),
            $data['thoi_luong_phim'],
            trim($data['quoc_gia']),
            trim($data['gia_han_tuoi']),
            $data['date_phat_hanh'],
            (int) $data['id_loai'],
            trim((string) ($data['link_trailer'] ?? ''))
        );

        return redirect()->route('admin.movies.index')->with('ok', 'Đã cập nhật phim.');
    }

    public function destroy(int $movie): RedirectResponse
    {
        try {
            $this->movies->delete($movie);
        } catch (Throwable $e) {
            return redirect()->route('admin.movies.index')->withErrors(['del' => 'Không xóa được (có thể còn vé / lịch chiếu liên quan).']);
        }

        return redirect()->route('admin.movies.index')->with('ok', 'Đã xóa phim.');
    }

    private function safeImageName(string $original): string
    {
        $base = basename($original);
        $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', $base) ?? 'poster.jpg';

        return time().'_'.$base;
    }
}
