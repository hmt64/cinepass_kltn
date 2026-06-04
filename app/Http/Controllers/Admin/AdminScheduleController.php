<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\MovieService;
use App\Services\Admin\RapService;
use App\Services\Admin\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminScheduleController extends Controller
{
    public function __construct(
        private ScheduleService $schedules,
        private MovieService $movies,
        private RapService $raps,
    ) {}

    public function index(): View
    {
        return view('admin.schedules.index', [
            'schedules' => $this->schedules->all(),
            'today' => now()->format('Y-m-d'),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.create', [
            'movies' => $this->movies->list(null, null),
            'minDate' => now()->format('Y-m-d'),
            'raps' => Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')
                ? $this->raps->all()
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'id_phim' => ['required', 'integer', 'exists:phim,id'],
            'ngay_chieu' => ['required', 'date', 'after_or_equal:today'],
        ];
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap') && count($this->raps->all()) > 0) {
            $rules['id_rap'] = ['required', 'integer', 'exists:rapchieu,id'];
        }
        $data = $request->validate($rules, [
            'ngay_chieu.after_or_equal' => 'Ngày chiếu phải là hôm nay hoặc tương lai.',
        ]);

        $rapId = Schema::hasColumn('lichchieu', 'id_rap') ? (int) ($data['id_rap'] ?? 0) : null;
        $this->schedules->create((int) $data['id_phim'], $data['ngay_chieu'], $rapId > 0 ? $rapId : null);

        return redirect()->route('admin.schedules.index')->with('ok', 'Đã thêm lịch chiếu.');
    }

    public function edit(int $schedule): View
    {
        $row = $this->schedules->find($schedule);
        abort_if($row === null, 404);

        return view('admin.schedules.edit', [
            'schedule' => $row,
            'movies' => $this->movies->list(null, null),
            'minDate' => now()->format('Y-m-d'),
            'raps' => Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')
                ? $this->raps->all()
                : [],
            'slotCount' => $this->schedules->countSlots($schedule),
        ]);
    }

    public function update(Request $request, int $schedule): RedirectResponse
    {
        abort_if($this->schedules->find($schedule) === null, 404);

        $rules = [
            'id_phim' => ['required', 'integer', 'exists:phim,id'],
            'ngay_chieu' => ['required', 'date', 'after_or_equal:today'],
        ];
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')
            && $this->schedules->countSlots($schedule) === 0
            && count($this->raps->all()) > 0) {
            $rules['id_rap'] = ['required', 'integer', 'exists:rapchieu,id'];
        }
        $data = $request->validate($rules, [
            'ngay_chieu.after_or_equal' => 'Ngày chiếu phải là hôm nay hoặc tương lai.',
        ]);

        $rapId = null;
        if (Schema::hasColumn('lichchieu', 'id_rap')) {
            $rapId = $this->schedules->countSlots($schedule) > 0
                ? null
                : (int) ($data['id_rap'] ?? 0);
            if ($rapId === 0) {
                $rapId = null;
            }
        }
        $this->schedules->update($schedule, (int) $data['id_phim'], $data['ngay_chieu'], $rapId);

        return redirect()->route('admin.schedules.index')->with('ok', 'Đã cập nhật lịch chiếu.');
    }

    public function destroy(int $schedule): RedirectResponse
    {
        abort_if($this->schedules->find($schedule) === null, 404);

        if ($this->schedules->countSlots($schedule) > 0) {
            return redirect()->route('admin.schedules.index')->withErrors(['del' => 'Không xóa được: còn khung giờ chiếu. Xóa khung giờ trước.']);
        }

        $this->schedules->delete($schedule);

        return redirect()->route('admin.schedules.index')->with('ok', 'Đã xóa lịch chiếu.');
    }
}
