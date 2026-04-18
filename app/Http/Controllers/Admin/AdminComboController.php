<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminComboController extends Controller
{
    public function __construct(
        private AdminDataService $admin
    ) {}

    public function index(): View
    {
        return view('admin.combos.index', [
            'combos' => $this->admin->combos(),
        ]);
    }

    public function create(): View
    {
        return view('admin.combos.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ten' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:80'],
            'mo_ta' => ['nullable', 'string', 'max:500'],
            'gia' => ['required', 'integer', 'min:0', 'max:100000000'],
            'thu_tu' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $slug = Str::slug($data['ten'], '_');
        }
        if ($slug === '') {
            $slug = 'combo_'.now()->format('YmdHis');
        }
        if ($this->admin->comboSlugTaken($slug)) {
            return redirect()->back()->withInput()->withErrors(['slug' => 'Slug đã tồn tại, chọn slug khác.']);
        }

        $this->admin->insertCombo(
            $slug,
            trim($data['ten']),
            isset($data['mo_ta']) ? trim((string) $data['mo_ta']) : null,
            (int) $data['gia'],
            (int) ($data['thu_tu'] ?? 0)
        );

        return redirect()->route('admin.combos.index')->with('ok', 'Đã thêm combo.');
    }

    public function edit(int $combo): View
    {
        $row = $this->admin->combo($combo);
        abort_if($row === null, 404);

        return view('admin.combos.edit', ['combo' => $row]);
    }

    public function update(Request $request, int $combo): RedirectResponse
    {
        $row = $this->admin->combo($combo);
        abort_if($row === null, 404);

        $data = $request->validate([
            'ten' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:80'],
            'mo_ta' => ['nullable', 'string', 'max:500'],
            'gia' => ['required', 'integer', 'min:0', 'max:100000000'],
            'thu_tu' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $slug = trim($data['slug']);
        if ($this->admin->comboSlugTaken($slug, $combo)) {
            return redirect()->back()->withInput()->withErrors(['slug' => 'Slug đã tồn tại, chọn slug khác.']);
        }

        $this->admin->updateCombo(
            $combo,
            $slug,
            trim($data['ten']),
            isset($data['mo_ta']) ? trim((string) $data['mo_ta']) : null,
            (int) $data['gia'],
            (int) ($data['thu_tu'] ?? 0)
        );

        return redirect()->route('admin.combos.index')->with('ok', 'Đã cập nhật combo.');
    }

    public function destroy(int $combo): RedirectResponse
    {
        abort_if($this->admin->combo($combo) === null, 404);
        $this->admin->deleteCombo($combo);

        return redirect()->route('admin.combos.index')->with('ok', 'Đã xóa combo.');
    }
}
