<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminScheduleController extends Controller
{
    public function __construct(
        private AdminDataService $admin
    ) {}

    public function index(): View
    {
        return view('admin.schedules.index', [
            'schedules' => $this->admin->allSchedules(),
            'today' => now()->format('Y-m-d'),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.create', [
            'movies' => $this->admin->adminMovieList(null, null),
            'minDate' => now()->format('Y-m-d'),
            'raps' => Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')
                ? $this->admin->allRaps()
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'id_phim' => ['required', 'integer', 'exists:phim,id'],
            'ngay_chieu' => ['required', 'date', 'after_or_equal:today'],
        ];
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap') && count($this->admin->allRaps()) > 0) {
            $rules['id_rap'] = ['required', 'integer', 'exists:rapchieu,id'];
        }
        $data = $request->validate($rules, [
            'ngay_chieu.after_or_equal' => 'Ngày chiếu phải là hôm nay hoặc tương lai.',
        ]);

        $rapId = Schema::hasColumn('lichchieu', 'id_rap') ? (int) ($data['id_rap'] ?? 0) : null;
        $this->admin->insertSchedule((int) $data['id_phim'], $data['ngay_chieu'], $rapId > 0 ? $rapId : null);

        return redirect()->route('admin.schedules.index')->with('ok', 'Đã thêm lịch chiếu.');
    }

    public function edit(int $schedule): View
    {
        $row = $this->admin->schedule($schedule);
        abort_if($row === null, 404);

        return view('admin.schedules.edit', [
            'schedule' => $row,
            'movies' => $this->admin->adminMovieList(null, null),
            'minDate' => now()->format('Y-m-d'),
            'raps' => Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')
                ? $this->admin->allRaps()
                : [],
            'slotCount' => $this->admin->countSlotsInSchedule($schedule),
        ]);
    }

    public function update(Request $request, int $schedule): RedirectResponse
    {
        abort_if($this->admin->schedule($schedule) === null, 404);

        $rules = [
            'id_phim' => ['required', 'integer', 'exists:phim,id'],
            'ngay_chieu' => ['required', 'date', 'after_or_equal:today'],
        ];
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')
            && $this->admin->countSlotsInSchedule($schedule) === 0
            && count($this->admin->allRaps()) > 0) {
            $rules['id_rap'] = ['required', 'integer', 'exists:rapchieu,id'];
        }
        $data = $request->validate($rules, [
            'ngay_chieu.after_or_equal' => 'Ngày chiếu phải là hôm nay hoặc tương lai.',
        ]);

        $rapId = null;
        if (Schema::hasColumn('lichchieu', 'id_rap')) {
            $rapId = $this->admin->countSlotsInSchedule($schedule) > 0
                ? null
                : (int) ($data['id_rap'] ?? 0);
            if ($rapId === 0) {
                $rapId = null;
            }
        }
        $this->admin->updateSchedule($schedule, (int) $data['id_phim'], $data['ngay_chieu'], $rapId);

        return redirect()->route('admin.schedules.index')->with('ok', 'Đã cập nhật lịch chiếu.');
    }

    public function destroy(int $schedule): RedirectResponse
    {
        abort_if($this->admin->schedule($schedule) === null, 404);

        if ($this->admin->countSlotsInSchedule($schedule) > 0) {
            return redirect()->route('admin.schedules.index')->withErrors(['del' => 'Không xóa được: còn khung giờ chiếu. Xóa khung giờ trước.']);
        }

        $this->admin->deleteSchedule($schedule);

        return redirect()->route('admin.schedules.index')->with('ok', 'Đã xóa lịch chiếu.');
    }
}
