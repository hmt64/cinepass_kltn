<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = session('user');
        if (! is_array($user) || empty($user['id'])) {
            return redirect()
                ->route('account.login')
                ->withErrors(['login' => 'đăng nhập đi để đặt vé!']);
        }
        if ((int) ($user['vai_tro'] ?? 1) !== 0) {
            abort(403);
        }

        return $next($request);
    }
}
