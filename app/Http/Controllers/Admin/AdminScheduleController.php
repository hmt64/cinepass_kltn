<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_phim' => ['required', 'integer', 'exists:phim,id'],
            'ngay_chieu' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'ngay_chieu.after_or_equal' => 'Ngày chiếu phải là hôm nay hoặc tương lai.',
        ]);

        $this->admin->insertSchedule((int) $data['id_phim'], $data['ngay_chieu']);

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
        ]);
    }

    public function update(Request $request, int $schedule): RedirectResponse
    {
        abort_if($this->admin->schedule($schedule) === null, 404);

        $data = $request->validate([
            'id_phim' => ['required', 'integer', 'exists:phim,id'],
            'ngay_chieu' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'ngay_chieu.after_or_equal' => 'Ngày chiếu phải là hôm nay hoặc tương lai.',
        ]);

        $this->admin->updateSchedule($schedule, (int) $data['id_phim'], $data['ngay_chieu']);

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
