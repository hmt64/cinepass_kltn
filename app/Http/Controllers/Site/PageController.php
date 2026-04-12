<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    public function contact(): View
    {
        return view('site.pages.contact');
    }

    public function cinemas(): View
    {
        return view('site.pages.cinemas');
    }

    public function news(): View
    {
        return view('site.pages.news');
    }
}
