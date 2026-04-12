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

        return view('site.home', [
            'hotMovies' => $this->data->hotMovies(),
            'comingSoonMovies' => $this->data->comingSoonMovies(),
        ]);
    }
}
