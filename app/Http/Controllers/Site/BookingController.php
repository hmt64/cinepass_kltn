<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CinepassDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private CinepassDataService $data
    ) {}

    public function schedule(Request $request, int $movie): View
    {
        $phim = $this->data->movie($movie);
        abort_if($phim === null, 404);

        $realtime = now()->format('Y-m-d H:i:s');
        $scheduleId = (int) $request->query('schedule_id', 0);
        $timeSlots = $scheduleId > 0 ? $this->data->timeSlotsForSchedule($scheduleId) : [];

        return view('site.booking.schedule', [
            'movie' => $phim,
            'schedules' => $this->data->schedulesForMovie($movie),
            'timeSlots' => $timeSlots,
            'activeScheduleId' => $scheduleId,
            'realtime' => $realtime,
        ]);
    }

    public function seats(Request $request, int $movie): View|RedirectResponse
    {
        $scheduleId = (int) $request->query('schedule_id');
        $slotId = (int) $request->query('slot_id');
        abort_if($scheduleId < 1 || $slotId < 1, 404);

        $summary = $this->data->bookingSummary($movie, $scheduleId, $slotId);
        abort_if($summary === null, 404);

        $seatStatuses = $this->data->seatHoldStatusByCode($slotId, $scheduleId, $movie);
        $locked = array_keys($seatStatuses);

        if ($request->isMethod('post')) {
            $seats = $request->input('ten_ghe', []);
            if (! is_array($seats) || count($seats) === 0) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['seats' => 'Phải chọn ghế']);
            }

            $total = 0;
            $normalized = [];
            foreach ($seats as $seat) {
                $seat = strtoupper(trim((string) $seat));
                if ($seat === '' || in_array($seat, $locked, true)) {
                    return redirect()->back()->withErrors(['seats' => 'Ghế không hợp lệ hoặc đã được đặt.']);
                }
                $unit = $this->data->seatUnitPrice($seat);
                if ($unit === null) {
                    return redirect()->back()->withErrors(['seats' => 'Ghế không hợp lệ.']);
                }
                $normalized[] = $seat;
                $total += $unit;
            }
            if ((int) $request->input('giaghe') !== $total) {
                return redirect()->back()->withErrors(['seats' => 'Tổng tiền không khớp, vui lòng chọn lại ghế.']);
            }

            $request->session()->put('booking_flow', [
                'movie_id' => $movie,
                'schedule_id' => $scheduleId,
                'slot_id' => $slotId,
                'tieu_de' => $summary->tieu_de,
                'ngay_chieu' => $summary->ngay_chieu,
                'thoi_gian_chieu' => $summary->thoi_gian_chieu,
                'seats' => array_values(array_unique($normalized)),
                'price' => $total,
            ]);

            return redirect()->route('booking.review');
        }

        return view('site.booking.seats', [
            'movie' => $this->data->movie($movie),
            'summary' => $summary,
            'seatStatuses' => $seatStatuses,
            'seatRows' => config('cinepass.seat_rows', []),
        ]);
    }

    public function review(Request $request): View|RedirectResponse
    {
        $flow = $request->session()->get('booking_flow');
        if (! is_array($flow) || empty($flow['seats'])) {
            return redirect()->route('home')->withErrors(['booking' => 'Phiên đặt vé đã hết hạn.']);
        }

        return view('site.booking.review', ['flow' => $flow]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $flow = $request->session()->get('booking_flow');
        if (! is_array($flow) || empty($flow['seats'])) {
            return redirect()->route('home')->withErrors(['booking' => 'Phiên đặt vé đã hết hạn.']);
        }

        $user = $request->session()->get('user', []);
        $userId = (int) ($user['id'] ?? 0);
        abort_if($userId === 0, 403);

        $ngayTt = now()->format('Y-m-d H:i:s');
        $price = (int) $flow['price'];
        $ghe = implode(',', $flow['seats']);
        $idHd = $this->data->createInvoice($ngayTt, $price);
        $this->data->createTicket(
            $price,
            $ngayTt,
            $ghe,
            $userId,
            (int) $flow['slot_id'],
            $idHd,
            (int) $flow['schedule_id'],
            (int) $flow['movie_id'],
            null
        );

        $request->session()->forget('booking_flow');
        $request->session()->put('booking_invoice_id', $idHd);

        return redirect()->route('booking.success');
    }

    public function success(Request $request): View
    {
        $invoiceId = (int) $request->session()->get('booking_invoice_id', 0);

        return view('site.booking.success', ['invoiceId' => $invoiceId]);
    }
}
