<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\CustomerService;
use Illuminate\View\View;

class AdminCustomerController extends Controller
{
    public function __construct(
        private CustomerService $customers
    ) {}

    public function index(): View
    {
        return view('admin.customers.index', [
            'customers' => $this->customers->list(),
        ]);
    }
}
