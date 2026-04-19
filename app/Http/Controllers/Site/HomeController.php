<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CinepassDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private CinepassDataService $data
    ) {}

    public function index(Request $request): View
    {
        $request->session()->forget(['booking_flow', 'booking_invoice_id', 'booking_ticket_id']);

        $rap = $this->data->resolveSelectedRap($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        return view('site.home', [
            'hotMovies' => $this->data->hotMovies($rapId),
            'comingSoonMovies' => $this->data->comingSoonMovies(),
        ]);
    }
}
