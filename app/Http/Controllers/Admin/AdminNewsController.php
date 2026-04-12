<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class AdminNewsController extends Controller
{
    public function __construct(
        private AdminDataService $admin
    ) {}

    public function index(): View
    {
        return view('admin.news.index', [
            'articles' => $this->admin->adminNewsList(),
            'needsMigrate' => ! $this->admin->newsTableExists(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! $this->admin->newsTableExists()) {
            return redirect()->route('admin.news.index')->withErrors(['db' => 'Chưa có bảng tin_tuc. Chạy: php artisan migrate']);
        }

        return view('admin.news.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->admin->newsTableExists()) {
            return redirect()->route('admin.news.index')->withErrors(['db' => 'Chưa có bảng tin_tuc. Chạy: php artisan migrate']);
        }

        $data = $request->validate([
            'tieu_de' => ['required', 'string', 'max:500'],
            'trich_dan' => ['nullable', 'string', 'max:2000'],
            'noi_dung' => ['required', 'string'],
            'img' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $file = $request->file('img');
        $name = $this->safeImageName($file->getClientOriginalName());
        $dir = public_path('site/imgnews');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        $file->move($dir, $name);

        $this->admin->insertNews(
            trim($data['tieu_de']),
            $name,
            isset($data['trich_dan']) ? trim((string) $data['trich_dan']) : null,
            trim($data['noi_dung'])
        );

        return redirect()->route('admin.news.index')->with('ok', 'Đã đăng bài tin.');
    }

    public function edit(int $news): View|RedirectResponse
    {
        $row = $this->admin->adminNewsRow($news);
        if ($row === null) {
            abort(404);
        }

        return view('admin.news.edit', ['article' => $row]);
    }

    public function update(Request $request, int $news): RedirectResponse
    {
        $row = $this->admin->adminNewsRow($news);
        if ($row === null) {
            abort(404);
        }

        $data = $request->validate([
            'tieu_de' => ['required', 'string', 'max:500'],
            'trich_dan' => ['nullable', 'string', 'max:2000'],
            'noi_dung' => ['required', 'string'],
            'img' => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $newFile = null;
        if ($request->hasFile('img')) {
            $file = $request->file('img');
            $newFile = $this->safeImageName($file->getClientOriginalName());
            $dir = public_path('site/imgnews');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $file->move($dir, $newFile);
            if (! empty($row->img)) {
                $old = public_path('site/imgnews/'.$row->img);
                if (is_file($old)) {
                    @unlink($old);
                }
            }
        }

        $this->admin->updateNews(
            $news,
            trim($data['tieu_de']),
            isset($data['trich_dan']) ? trim((string) $data['trich_dan']) : null,
            trim($data['noi_dung']),
            $newFile
        );

        return redirect()->route('admin.news.index')->with('ok', 'Đã cập nhật tin.');
    }

    public function destroy(int $news): RedirectResponse
    {
        $row = $this->admin->adminNewsRow($news);
        if ($row === null) {
            abort(404);
        }
        $this->admin->deleteNews($news);

        return redirect()->route('admin.news.index')->with('ok', 'Đã xóa tin.');
    }

    private function safeImageName(string $original): string
    {
        $base = basename($original);
        $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', $base) ?? 'news.jpg';

        return time().'_'.$base;
    }
}
