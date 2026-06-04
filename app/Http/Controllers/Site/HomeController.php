<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\MovieService;
use App\Services\Site\RapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private RapService $raps,
        private MovieService $movies,
    ) {}

    public function index(Request $request): View
    {
        $request->session()->forget(['booking_flow', 'booking_invoice_id', 'booking_ticket_id']);

        $rap = $this->raps->resolveSelected($request);
        $rapId = $rap !== null ? (int) $rap->id : null;

        return view('site.home', [
            'hotMovies' => $this->movies->hotMovies($rapId),
            'comingSoonMovies' => $this->movies->comingSoonMovies(),
        ]);
    }
}
