<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function __construct(
        private AdminDataService $admin
    ) {}

    public function loginForm(): View|RedirectResponse
    {
        if (session()->has('admin')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse|View
    {
        $request->validate([
            'user' => ['required', 'string'],
            'pass' => ['required', 'string'],
        ]);

        $user = $request->string('user')->toString();
        $pass = $request->string('pass')->toString();

        $row = $this->admin->findStaff($user, $pass);
        if ($row === null) {
            return view('admin.auth.login', [
                'error' => 'Sai mật khẩu hoặc tài khoản không có quyền quản trị.',
            ]);
        }

        session(['admin' => json_decode(json_encode($row), true)]);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('admin');

        return redirect()->route('admin.login');
    }
}
