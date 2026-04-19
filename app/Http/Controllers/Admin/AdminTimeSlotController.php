<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTimeSlotController extends Controller
{
    public function __construct(
        private AdminDataService $admin
    ) {}

    public function index(): View
    {
        return view('admin.time_slots.index', [
            'slots' => $this->admin->allTimeSlots(),
        ]);
    }

    public function create(): View
    {
        return view('admin.time_slots.create', [
            'schedules' => $this->admin->allSchedules(),
            'rooms' => $this->admin->allRooms(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_lich_chieu' => ['required', 'integer', 'exists:lichchieu,id'],
            'id_phong' => ['required', 'integer', 'exists:phongchieu,id'],
            'thoi_gian_chieu' => ['required', 'string', 'max:32'],
        ]);

        if (! $this->admin->roomBelongsToScheduleRap((int) $data['id_phong'], (int) $data['id_lich_chieu'])) {
            return redirect()->back()->withInput()->withErrors([
                'id_phong' => 'Phòng chiếu phải thuộc cùng chi nhánh / rạp với lịch đã chọn.',
            ]);
        }

        $this->admin->insertTimeSlot(
            (int) $data['id_lich_chieu'],
            trim($data['thoi_gian_chieu']),
            (int) $data['id_phong']
        );

        return redirect()->route('admin.time-slots.index')->with('ok', 'Đã thêm khung giờ chiếu.');
    }

    public function edit(int $time_slot): View
    {
        $row = $this->admin->timeSlot($time_slot);
        abort_if($row === null, 404);

        return view('admin.time_slots.edit', [
            'slot' => $row,
            'schedules' => $this->admin->allSchedules(),
            'rooms' => $this->admin->allRooms(),
        ]);
    }

    public function update(Request $request, int $time_slot): RedirectResponse
    {
        abort_if($this->admin->timeSlot($time_slot) === null, 404);

        $data = $request->validate([
            'id_lich_chieu' => ['required', 'integer', 'exists:lichchieu,id'],
            'id_phong' => ['required', 'integer', 'exists:phongchieu,id'],
            'thoi_gian_chieu' => ['required', 'string', 'max:32'],
        ]);

        if (! $this->admin->roomBelongsToScheduleRap((int) $data['id_phong'], (int) $data['id_lich_chieu'])) {
            return redirect()->back()->withInput()->withErrors([
                'id_phong' => 'Phòng chiếu phải thuộc cùng chi nhánh / rạp với lịch đã chọn.',
            ]);
        }

        $this->admin->updateTimeSlot(
            $time_slot,
            (int) $data['id_lich_chieu'],
            trim($data['thoi_gian_chieu']),
            (int) $data['id_phong']
        );

        return redirect()->route('admin.time-slots.index')->with('ok', 'Đã cập nhật khung giờ chiếu.');
    }

    public function destroy(int $time_slot): RedirectResponse
    {
        abort_if($this->admin->timeSlot($time_slot) === null, 404);

        if ($this->admin->countTicketsForTimeSlot($time_slot) > 0) {
            return redirect()->route('admin.time-slots.index')->withErrors(['del' => 'Không xóa được: đã có vé gắn với suất này.']);
        }

        $this->admin->deleteTimeSlot($time_slot);

        return redirect()->route('admin.time-slots.index')->with('ok', 'Đã xóa khung giờ chiếu.');
    }
}
