<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = session('admin');
        if (! is_array($admin) || empty($admin['id'])) {
            return redirect()
                ->route('admin.login')
                ->withErrors(['login' => 'Vui lòng đăng nhập quản trị.']);
        }

        if ((int) ($admin['vai_tro'] ?? -1) !== 1) {
            abort(403);
        }

        return $next($request);
    }
}
