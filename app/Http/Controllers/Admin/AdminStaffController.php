<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminStaffController extends Controller
{
    public function __construct(
        private StaffService $staff
    ) {}

    public function index(): View
    {
        return view('admin.staff.index', [
            'staff' => $this->staff->list(),
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'user' => ['required', 'string', 'max:190'],
            'pass' => ['required', 'string', 'min:4', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:50'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
            'vai_tro' => ['required', 'integer', 'in:1,2'],
        ]);

        if ($this->staff->usernameTaken($data['user'])) {
            return redirect()->back()->withInput()->withErrors(['user' => 'Tên đăng nhập đã tồn tại.']);
        }

        $this->staff->create(
            trim($data['name']),
            trim($data['user']),
            $data['pass'],
            trim($data['email']),
            trim((string) ($data['phone'] ?? '')),
            trim((string) ($data['dia_chi'] ?? '')),
            (int) $data['vai_tro']
        );

        return redirect()->route('admin.staff.index')->with('ok', 'Đã thêm tài khoản quản trị.');
    }

    public function edit(int $staff): View
    {
        $row = $this->staff->find($staff);
        abort_if($row === null, 404);

        return view('admin.staff.edit', ['staff' => $row]);
    }

    public function update(Request $request, int $staff): RedirectResponse
    {
        $row = $this->staff->find($staff);
        abort_if($row === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'user' => ['required', 'string', 'max:190'],
            'pass' => ['nullable', 'string', 'min:4', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:50'],
            'dia_chi' => ['nullable', 'string', 'max:500'],
            'vai_tro' => ['required', 'integer', 'in:1,2'],
        ]);

        if ($this->staff->usernameTaken($data['user'], $staff)) {
            return redirect()->back()->withInput()->withErrors(['user' => 'Tên đăng nhập đã tồn tại.']);
        }

        $sessionAdmin = session('admin', []);
        $sessionId = (int) ($sessionAdmin['id'] ?? 0);
        $newRole = (int) $data['vai_tro'];
        if ($sessionId === $staff && $newRole !== 1) {
            return redirect()->back()->withInput()->withErrors(['vai_tro' => 'Bạn không thể tự hạ quyền của chính mình.']);
        }

        if ((int) ($row->vai_tro ?? 0) === 1 && $newRole !== 1) {
            $cnt = $this->staff->countStaffRole();
            if ($cnt <= 1) {
                return redirect()->back()->withInput()->withErrors(['vai_tro' => 'Phải còn ít nhất một tài khoản Quản trị viên (vai trò 1).']);
            }
        }

        $pass = isset($data['pass']) && $data['pass'] !== '' ? $data['pass'] : null;

        $this->staff->update(
            $staff,
            trim($data['name']),
            trim($data['user']),
            trim($data['email']),
            trim((string) ($data['phone'] ?? '')),
            trim((string) ($data['dia_chi'] ?? '')),
            $newRole,
            $pass
        );

        if ($sessionId === $staff) {
            $fresh = $this->staff->find($staff);
            if ($fresh !== null) {
                session(['admin' => json_decode(json_encode($fresh), true)]);
            }
        }

        return redirect()->route('admin.staff.index')->with('ok', 'Đã cập nhật tài khoản quản trị.');
    }

    public function destroy(int $staff): RedirectResponse
    {
        $row = $this->staff->find($staff);
        abort_if($row === null, 404);

        $sessionId = (int) (session('admin')['id'] ?? 0);
        if ($sessionId === $staff) {
            return redirect()->route('admin.staff.index')->withErrors(['del' => 'Không thể xóa chính tài khoản đang đăng nhập.']);
        }

        if ((int) ($row->vai_tro ?? 0) === 1) {
            $cnt = $this->staff->countStaffRole();
            if ($cnt <= 1) {
                return redirect()->route('admin.staff.index')->withErrors(['del' => 'Không xóa được: cần ít nhất một Quản trị viên.']);
            }
        }

        $this->staff->delete($staff);

        return redirect()->route('admin.staff.index')->with('ok', 'Đã xóa tài khoản quản trị.');
    }
}
