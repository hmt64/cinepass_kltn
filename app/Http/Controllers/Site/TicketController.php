<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\BookingService;
use App\Support\TicketQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private BookingService $booking,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->session()->get('user', []);
        $id = (int) ($user['id'] ?? 0);
        if ($id === 0) {
            return redirect()->route('account.login');
        }

        return view('site.tickets.index', [
            'tickets' => $this->booking->ticketsForCustomer($id),
        ]);
    }

    public function show(Request $request, int $ticket): View|RedirectResponse
    {
        $user = $request->session()->get('user', []);
        $userId = (int) ($user['id'] ?? 0);
        if ($userId === 0) {
            return redirect()->route('account.login');
        }

        $row = $this->booking->ticketDetail($ticket);
        abort_if($row === null, 404);
        if ((int) ($row->id_tk ?? 0) !== $userId) {
            abort(403);
        }

        return view('site.tickets.show', ['ticket' => $row]);
    }

    public function cancel(Request $request, int $ticket): RedirectResponse
    {
        $user = $request->session()->get('user', []);
        $userId = (int) ($user['id'] ?? 0);
        abort_if($userId === 0, 403);

        $row = $this->booking->ticketDetail($ticket);
        abort_if($row === null, 404);
        if ((int) ($row->id_tk ?? 0) !== $userId) {
            abort(403);
        }

        $this->booking->cancelTicket($ticket);

        return redirect()->route('tickets.show', ['ticket' => $ticket]);
    }

    public function verify(int $ticket, string $sig): View
    {
        abort_unless(TicketQr::verify($ticket, $sig), 404);

        $row = $this->booking->ticketDetail($ticket);
        abort_if($row === null, 404);

        return view('site.tickets.verify', ['ticket' => $row]);
    }
}
