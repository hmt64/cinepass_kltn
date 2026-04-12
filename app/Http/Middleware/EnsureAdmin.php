<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = session('admin');
        if (! is_array($admin) || empty($admin['id'])) {
            return redirect()
                ->route('admin.login')
                ->withErrors(['login' => 'Vui lòng đăng nhập quản trị.']);
        }

        $role = (int) ($admin['vai_tro'] ?? -1);
        if (! in_array($role, [1, 2], true)) {
            abort(403);
        }

        return $next($request);
    }
}
