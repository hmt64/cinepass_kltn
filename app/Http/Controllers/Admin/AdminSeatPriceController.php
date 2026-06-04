<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\SeatPriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSeatPriceController extends Controller
{
    public function __construct(
        private SeatPriceService $seatPrices
    ) {}

    public function index(): View
    {
        return view('admin.seat_prices.index', [
            'tiers' => $this->seatPrices->all(),
        ]);
    }

    public function update(Request $request, int $tier): RedirectResponse
    {
        $row = $this->seatPrices->find($tier);
        abort_if($row === null, 404);

        $data = $request->validate([
            'ten' => ['required', 'string', 'max:100'],
            'gia' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        $this->seatPrices->update($tier, trim($data['ten']), (int) $data['gia']);

        return redirect()->route('admin.seat-prices.index')->with('ok', 'Đã cập nhật giá vé cho loại ghế.');
    }
}
