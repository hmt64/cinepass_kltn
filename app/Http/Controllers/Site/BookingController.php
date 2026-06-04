<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\TicketPaidMail;
use App\Services\Site\BookingService;
use App\Services\Site\MovieService;
use App\Services\Site\RapService;
use App\Support\ShowtimeSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private RapService $raps,
        private MovieService $movies,
        private BookingService $booking,
    ) {}

    public function schedule(Request $request, int $movie): View
    {
        $phim = $this->movies->find($movie);
        abort_if($phim === null, 404);

        if ((int) $request->query('rap_id', 0) > 0) {
            $this->raps->setSelectedId($request, (int) $request->query('rap_id'));
        }
        $selectedRap = $this->raps->resolveSelected($request);
        $rapId = $selectedRap !== null ? (int) $selectedRap->id : null;

        $today = now()->format('Y-m-d');
        $allSchedules = $this->movies->schedulesForMovie($movie, $rapId);
        $schedules = array_values(array_filter(
            $allSchedules,
            static fn ($row) => substr((string) ($row->ngay_chieu ?? ''), 0, 10) >= $today
        ));

        $scheduleId = (int) $request->query('schedule_id', 0);
        $allowedIds = array_map(static fn ($row) => (int) $row->id, $schedules);
        if ($scheduleId > 0 && ! in_array($scheduleId, $allowedIds, true)) {
            $scheduleId = 0;
        }
        $timeSlots = $scheduleId > 0 ? $this->movies->timeSlotsForSchedule($scheduleId) : [];

        $timeSlots = array_values(array_filter($timeSlots, static function ($g) {
            if (ShowtimeSlot::hasStarted($g->ngay_chieu ?? '', $g->thoi_gian_chieu ?? '')) {
                return false;
            }

            return true;
        }));

        return view('site.booking.schedule', [
            'movie' => $phim,
            'schedules' => $schedules,
            'timeSlots' => $timeSlots,
            'activeScheduleId' => $scheduleId,
            'selectedRap' => $selectedRap,
        ]);
    }

    public function seats(Request $request, int $movie): View|RedirectResponse
    {
        $scheduleId = (int) $request->query('schedule_id');
        $slotId = (int) $request->query('slot_id');
        abort_if($scheduleId < 1 || $slotId < 1, 404);

        $summary = $this->booking->bookingSummary($movie, $scheduleId, $slotId);
        abort_if($summary === null, 404);

        if (ShowtimeSlot::hasStarted($summary->ngay_chieu ?? '', $summary->thoi_gian_chieu ?? '')) {
            $back = ['movie' => $movie, 'schedule_id' => $scheduleId];
            $rid = $this->raps->resolveSelected($request)?->id;
            if ($rid) {
                $back['rap_id'] = (int) $rid;
            }

            return redirect()
                ->route('booking.schedule', $back)
                ->withErrors(['booking' => 'Suất chiếu này đã qua giờ, vui lòng chọn suất khác.']);
        }

        $seatStatuses = $this->booking->seatHoldStatusByCode($slotId, $scheduleId, $movie);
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
                $unit = $this->booking->seatUnitPrice($seat);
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
                'seat_price' => $total,
                'combo_items' => [],
                'combo_price' => 0,
                'combo_text' => '',
                'price' => $total,
            ]);

            return redirect()->route('booking.combos');
        }

        return view('site.booking.seats', [
            'movie' => $this->movies->find($movie),
            'summary' => $summary,
            'seatStatuses' => $seatStatuses,
            'seatRows' => $this->booking->seatRowsWithPrices(),
        ]);
    }

    public function combos(Request $request): View|RedirectResponse
    {
        $flow = $request->session()->get('booking_flow');
        if (! is_array($flow) || empty($flow['seats'])) {
            return redirect()->route('home')->withErrors(['booking' => 'Phiên đặt vé đã hết hạn.']);
        }

        $combos = $this->booking->activeCombos();
        $maxPer = (int) config('cinepass.combos_max_per_item', 10);

        if ($request->isMethod('post')) {
            $qty = $request->input('qty', []);
            $qty = is_array($qty) ? $qty : [];

            $chosen = [];
            $comboTotal = 0;
            $textParts = [];

            foreach ($combos as $item) {
                $key = (string) ($item->slug ?? '');
                if ($key === '') {
                    continue;
                }
                $n = (int) ($qty[$key] ?? 0);
                if ($n < 0) {
                    $n = 0;
                }
                if ($n > $maxPer) {
                    $n = $maxPer;
                }
                if ($n === 0) {
                    continue;
                }
                $price = (int) ($item->gia ?? 0);
                $chosen[$key] = ['name' => $item->ten, 'qty' => $n, 'price' => $price];
                $comboTotal += $price * $n;
                $textParts[] = $item->ten.' x'.$n;
            }

            $seatPrice = (int) ($flow['seat_price'] ?? $flow['price'] ?? 0);
            $flow['combo_items'] = $chosen;
            $flow['combo_price'] = $comboTotal;
            $flow['combo_text'] = implode(', ', $textParts);
            $flow['price'] = $seatPrice + $comboTotal;

            $request->session()->put('booking_flow', $flow);

            return redirect()->route('booking.review');
        }

        return view('site.booking.combos', [
            'flow' => $flow,
            'combos' => $combos,
            'maxPer' => $maxPer,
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
        $comboText = trim((string) ($flow['combo_text'] ?? ''));
        $idHd = $this->booking->createInvoice($ngayTt, $price);
        $payMinutes = (int) config('cinepass.booking_payment_timeout_minutes', 4);
        $deadline = now()->addMinutes($payMinutes)->format('Y-m-d H:i:s');
        $veId = $this->booking->createTicket(
            $price,
            $ngayTt,
            $ghe,
            $userId,
            (int) $flow['slot_id'],
            $idHd,
            (int) $flow['schedule_id'],
            (int) $flow['movie_id'],
            $comboText !== '' ? $comboText : null,
            0,
            $deadline
        );

        $request->session()->forget('booking_flow');
        $request->session()->put('booking_payment', [
            've_id' => $veId,
            'invoice_id' => $idHd,
            'expires_at' => $deadline,
        ]);

        return redirect()->route('booking.pay');
    }

    public function pay(Request $request): View|RedirectResponse
    {
        $user = $request->session()->get('user', []);
        $userId = (int) ($user['id'] ?? 0);
        abort_if($userId === 0, 403);

        $pay = $request->session()->get('booking_payment');
        if (! is_array($pay) || empty($pay['ve_id'])) {
            return redirect()->route('home')->withErrors(['booking' => 'Không có giao dịch chờ thanh toán.']);
        }

        $veId = (int) $pay['ve_id'];
        if ($this->booking->cancelPendingIfExpired($veId, $userId)) {
            $request->session()->forget('booking_payment');

            return redirect()->route('home')->withErrors(['booking' => 'Đơn đã hủy do quá thời gian thanh toán. Ghế đã được nhả lại.']);
        }

        $ticket = $this->booking->ticketDetail($veId);
        if ($ticket === null || (int) ($ticket->id_tk ?? 0) !== $userId || (int) ($ticket->trang_thai ?? -1) !== 0) {
            $request->session()->forget('booking_payment');

            return redirect()->route('home')->withErrors(['booking' => 'Phiên thanh toán không hợp lệ hoặc đã xử lý.']);
        }

        $invoiceId = (int) ($pay['invoice_id'] ?? 0);
        $bank = config('cinepass.fake_bank_transfer', []);
        $qrData = 'CinePass|HD:'.$invoiceId.'|VE:'.$veId.'|'.((int) ($ticket->price ?? 0)).'VND';
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data='.rawurlencode($qrData);

        $deadline = $this->booking->paymentDeadlineForTicket($ticket);

        return view('site.booking.pay', [
            'ticket' => $ticket,
            'invoiceId' => $invoiceId,
            'bank' => is_array($bank) ? $bank : [],
            'qrUrl' => $qrUrl,
            'paymentExpiresAt' => $deadline->toIso8601String(),
            'paymentWarnSeconds' => (int) config('cinepass.booking_payment_warn_seconds', 120),
            'paymentTimeoutMinutes' => (int) config('cinepass.booking_payment_timeout_minutes', 4),
        ]);
    }

    public function completePayment(Request $request): RedirectResponse
    {
        $user = $request->session()->get('user', []);
        $userId = (int) ($user['id'] ?? 0);
        abort_if($userId === 0, 403);

        $pay = $request->session()->get('booking_payment');
        if (! is_array($pay) || empty($pay['ve_id'])) {
            return redirect()->route('home')->withErrors(['booking' => 'Không có giao dịch chờ thanh toán.']);
        }

        $veId = (int) $pay['ve_id'];
        $invoiceId = (int) ($pay['invoice_id'] ?? 0);

        if ($this->booking->cancelPendingIfExpired($veId, $userId)) {
            $request->session()->forget('booking_payment');

            return redirect()->route('home')->withErrors(['booking' => 'Đơn đã hủy do quá thời gian thanh toán.']);
        }

        if (! $this->booking->markPaidAfterTransfer($veId, $userId)) {
            $existing = $this->booking->ticketDetail($veId);
            if ($existing !== null && (int) ($existing->id_tk ?? 0) === $userId && (int) ($existing->trang_thai ?? 0) === 1) {
                $request->session()->forget('booking_payment');
                $request->session()->put('booking_invoice_id', $invoiceId);
                $request->session()->put('booking_ve_id', $veId);

                return redirect()->route('booking.success');
            }

            return redirect()->route('booking.pay')->withErrors(['pay' => 'Không thể xác nhận: vé không hợp lệ hoặc đã hủy.']);
        }

        $ticket = $this->booking->ticketDetail($veId);
        $email = trim((string) ($user['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                if ($ticket !== null) {
                    Mail::to($email)->send(new TicketPaidMail($ticket, $invoiceId));
                }
                $request->session()->flash('booking_email_sent', true);
            } catch (\Throwable $e) {
                report($e);
                $request->session()->flash('booking_email_sent', false);
                $request->session()->flash('booking_email_notice', 'Thanh toán đã ghi nhận nhưng gửi email thất bại. Vui lòng xem vé tại mục Vé của tôi.');
            }
        } else {
            $request->session()->flash('booking_email_sent', false);
            $request->session()->flash('booking_email_notice', 'Tài khoản chưa có email hợp lệ. Vé đã được kích hoạt — xem tại Vé của tôi.');
        }

        $request->session()->forget('booking_payment');
        $request->session()->put('booking_invoice_id', $invoiceId);
        $request->session()->put('booking_ve_id', $veId);

        return redirect()->route('booking.success');
    }

    public function success(Request $request): View
    {
        $invoiceId = (int) $request->session()->get('booking_invoice_id', 0);
        $veId = (int) $request->session()->get('booking_ve_id', 0);
        $ticket = $veId > 0 ? $this->booking->ticketDetail($veId) : null;

        return view('site.booking.success', [
            'invoiceId' => $invoiceId,
            'ticket' => $ticket,
        ]);
    }
}
