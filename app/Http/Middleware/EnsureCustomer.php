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
            session(['url.intended' => $this->intendedUrlAfterLogin($request)]);

            return redirect()
                ->route('account.login')
                ->withErrors(['login' => 'Vui lòng đăng nhập để chọn ghế và tiếp tục đặt vé.']);
        }
        if ((int) ($user['vai_tro'] ?? 1) !== 0) {
            abort(403);
        }

        return $next($request);
    }

    /**
     * Khi khách bấm suất chiếu (booking.seats), quay lại trang chọn lịch & giờ sau đăng nhập.
     */
    private function intendedUrlAfterLogin(Request $request): string
    {
        if ($request->routeIs('booking.seats')) {
            $movie = $request->route('movie');
            if ($movie !== null) {
                $params = ['movie' => $movie];
                $scheduleId = (int) $request->query('schedule_id', 0);
                if ($scheduleId > 0) {
                    $params['schedule_id'] = $scheduleId;
                }
                $rapId = (int) $request->query('rap_id', 0);
                if ($rapId <= 0) {
                    $rapId = (int) $request->session()->get('cinepass_selected_rap_id', 0);
                }
                if ($rapId > 0) {
                    $params['rap_id'] = $rapId;
                }

                return route('booking.schedule', $params);
            }
        }

        return $request->fullUrl();
    }
}
