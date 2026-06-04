<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminComboController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminGenreController;
use App\Http\Controllers\Admin\AdminMovieController;
use App\Http\Controllers\Admin\AdminNewsController;
use App\Http\Controllers\Admin\AdminRapController;
use App\Http\Controllers\Admin\AdminRoomController;
use App\Http\Controllers\Admin\AdminScheduleController;
use App\Http\Controllers\Admin\AdminSeatPriceController;
use App\Http\Controllers\Admin\AdminStaffController;
use App\Http\Controllers\Admin\AdminTimeSlotController;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\BookingController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\MovieController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');
Route::get('/movies/now-showing', [MovieController::class, 'nowShowing'])->name('movies.now-showing');
Route::get('/movies/coming-soon', [MovieController::class, 'comingSoon'])->name('movies.coming-soon');
Route::get('/movies/genre/{genre}', [MovieController::class, 'byGenre'])->name('movies.by-genre');
Route::get('/movies/{movie}', [MovieController::class, 'show'])->name('movies.show')->whereNumber('movie');

Route::get('/booking/movies/{movie}', [BookingController::class, 'schedule'])->name('booking.schedule')->whereNumber('movie');
Route::match(['get', 'post'], '/booking/movies/{movie}/seats', [BookingController::class, 'seats'])
    ->middleware('customer')
    ->name('booking.seats')
    ->whereNumber('movie');

Route::middleware('customer')->group(function () {
    Route::match(['get', 'post'], '/booking/combos', [BookingController::class, 'combos'])->name('booking.combos');
    Route::get('/booking/review', [BookingController::class, 'review'])->name('booking.review');
    Route::post('/booking/confirm', [BookingController::class, 'confirm'])->name('booking.confirm');
    Route::get('/booking/pay', [BookingController::class, 'pay'])->name('booking.pay');
    Route::post('/booking/pay/complete', [BookingController::class, 'completePayment'])->name('booking.pay.complete');
});

Route::get('/booking/success', [BookingController::class, 'success'])->name('booking.success');

Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/cinemas', [PageController::class, 'cinemas'])->name('pages.cinemas');
Route::post('/cinema/select', [PageController::class, 'selectCinema'])->name('cinema.select');
Route::get('/news', [PageController::class, 'news'])->name('pages.news');
Route::get('/news/{article}', [PageController::class, 'newsShow'])->name('pages.news.show')->whereNumber('article');

Route::get('/account/login', [AccountController::class, 'loginForm'])->name('account.login');
Route::post('/account/login', [AccountController::class, 'login'])->name('account.login.submit');
Route::get('/account/register', [AccountController::class, 'registerForm'])->name('account.register');
Route::post('/account/register', [AccountController::class, 'register'])->name('account.register.submit');
Route::post('/account/logout', [AccountController::class, 'logout'])->name('account.logout');
Route::get('/account/forgot-password', [AccountController::class, 'forgotPasswordForm'])->name('account.forgot-password');
Route::post('/account/forgot-password', [AccountController::class, 'forgotPassword'])->name('account.forgot-password.submit');

Route::middleware('customer')->group(function () {
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::post('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::match(['get', 'post'], '/account/change-password', [AccountController::class, 'changePassword'])->name('account.change-password');

    Route::get('/my-tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/my-tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show')->whereNumber('ticket');
    Route::post('/my-tickets/{ticket}/cancel', [TicketController::class, 'cancel'])->name('tickets.cancel')->whereNumber('ticket');
});

Route::get('/ve/xem/{ticket}/{sig}', [TicketController::class, 'verify'])
    ->name('tickets.verify')
    ->whereNumber('ticket');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('genres', AdminGenreController::class)->except(['show']);
        Route::resource('movies', AdminMovieController::class)->except(['show']);
        Route::resource('news', AdminNewsController::class)->except(['show']);
        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');

        Route::resource('raps', AdminRapController::class)->except(['show']);
        Route::resource('rooms', AdminRoomController::class)->except(['show']);
        Route::resource('schedules', AdminScheduleController::class)->except(['show']);
        Route::resource('time-slots', AdminTimeSlotController::class)->except(['show']);

        Route::get('/seat-prices', [AdminSeatPriceController::class, 'index'])->name('seat-prices.index');
        Route::put('/seat-prices/{tier}', [AdminSeatPriceController::class, 'update'])->name('seat-prices.update');
        Route::resource('combos', AdminComboController::class)->except(['show']);

        Route::middleware('super_admin')->group(function () {
            Route::resource('staff', AdminStaffController::class)->except(['show']);
        });
    });
});
