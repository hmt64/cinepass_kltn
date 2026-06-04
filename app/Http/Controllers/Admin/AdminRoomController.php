<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\RapService;
use App\Services\Admin\RoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminRoomController extends Controller
{
    public function __construct(
        private RoomService $rooms,
        private RapService $raps,
    ) {}

    public function index(): View
    {
        return view('admin.rooms.index', [
            'rooms' => $this->rooms->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.rooms.create', [
            'raps' => $this->raps->all(),
            'hasRap' => Schema::hasTable('rapchieu') && Schema::hasColumn('phongchieu', 'id_rap'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:190'],
        ];
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('phongchieu', 'id_rap')) {
            $rules['id_rap'] = ['required', 'integer', 'exists:rapchieu,id'];
        }
        $data = $request->validate($rules);

        $idRap = null;
        if (Schema::hasColumn('phongchieu', 'id_rap')) {
            $idRap = (int) ($data['id_rap'] ?? 0);
            if ($idRap < 1) {
                return redirect()->back()->withInput()->withErrors(['id_rap' => 'Chọn rạp.']);
            }
        }

        $this->rooms->create(trim($data['name']), $idRap);

        return redirect()->route('admin.rooms.index')->with('ok', 'Đã thêm phòng chiếu.');
    }

    public function edit(int $room): View
    {
        $row = $this->rooms->find($room);
        abort_if($row === null, 404);

        return view('admin.rooms.edit', [
            'room' => $row,
            'raps' => $this->raps->all(),
            'hasRap' => Schema::hasTable('rapchieu') && Schema::hasColumn('phongchieu', 'id_rap'),
        ]);
    }

    public function update(Request $request, int $room): RedirectResponse
    {
        abort_if($this->rooms->find($room) === null, 404);

        $rules = [
            'name' => ['required', 'string', 'max:190'],
        ];
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('phongchieu', 'id_rap')) {
            $rules['id_rap'] = ['required', 'integer', 'exists:rapchieu,id'];
        }
        $data = $request->validate($rules);

        $idRap = null;
        if (Schema::hasColumn('phongchieu', 'id_rap')) {
            $idRap = (int) ($data['id_rap'] ?? 0);
        }

        $this->rooms->update($room, trim($data['name']), $idRap);

        return redirect()->route('admin.rooms.index')->with('ok', 'Đã cập nhật phòng chiếu.');
    }

    public function destroy(int $room): RedirectResponse
    {
        abort_if($this->rooms->find($room) === null, 404);

        if ($this->rooms->countSlotsUsingRoom($room) > 0) {
            return redirect()->route('admin.rooms.index')->withErrors(['del' => 'Không xóa được: phòng đang có suất chiếu.']);
        }

        $this->rooms->delete($room);

        return redirect()->route('admin.rooms.index')->with('ok', 'Đã xóa phòng chiếu.');
    }
}
