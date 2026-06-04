<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\RapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminRapController extends Controller
{
    public function __construct(
        private RapService $raps
    ) {}

    public function index(): View
    {
        return view('admin.raps.index', [
            'raps' => $this->raps->all(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! Schema::hasTable('rapchieu')) {
            return redirect()->route('admin.dashboard')
                ->withErrors(['del' => 'Chưa có bảng rạp. Chạy php artisan migrate.']);
        }

        return view('admin.raps.create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('rapchieu'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
        ]);

        $this->raps->create(trim($data['name']), isset($data['dia_chi']) ? trim((string) $data['dia_chi']) : null);

        return redirect()->route('admin.raps.index')->with('ok', 'Đã thêm rạp.');
    }

    public function edit(int $rap): View|RedirectResponse
    {
        abort_unless(Schema::hasTable('rapchieu'), 404);
        $row = $this->raps->find($rap);
        abort_if($row === null, 404);

        return view('admin.raps.edit', ['rap' => $row]);
    }

    public function update(Request $request, int $rap): RedirectResponse
    {
        abort_unless(Schema::hasTable('rapchieu'), 404);
        abort_if($this->raps->find($rap) === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
        ]);

        $this->raps->update($rap, trim($data['name']), isset($data['dia_chi']) ? trim((string) $data['dia_chi']) : null);

        return redirect()->route('admin.raps.index')->with('ok', 'Đã cập nhật rạp.');
    }

    public function destroy(int $rap): RedirectResponse
    {
        abort_unless(Schema::hasTable('rapchieu'), 404);
        abort_if($this->raps->find($rap) === null, 404);

        if ($this->raps->countRooms($rap) > 0) {
            return redirect()->route('admin.raps.index')->withErrors(['del' => 'Không xóa được: còn phòng gắn với rạp này.']);
        }

        $this->raps->delete($rap);

        return redirect()->route('admin.raps.index')->with('ok', 'Đã xóa rạp.');
    }
}
