<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\SiteController;
use Core\Auth;
use Core\Router;

return static function (Router $router): void {
    $authMiddleware = static fn(): bool => Auth::requireAuth('/admin/login');

    $router->get('/', [SiteController::class, 'home']);
    $router->get('/login', [SiteController::class, 'loginForm']);
    $router->post('/login', [SiteController::class, 'login']);
    $router->post('/register', [SiteController::class, 'register']);
    $router->post('/logout', [SiteController::class, 'logout']);
    $router->get('/movie/{id}', [SiteController::class, 'movieDetail']);
    $router->get('/booking/step-1', [SiteController::class, 'bookingStep1']);
    $router->get('/booking/step-2', [SiteController::class, 'bookingStep2']);
    $router->post('/booking/step-2', [SiteController::class, 'bookingStep2']);
    $router->get('/booking/step-3', [SiteController::class, 'bookingStep3']);
    $router->post('/booking/step-3', [SiteController::class, 'bookingStep3']);
    $router->post('/booking/confirm', [SiteController::class, 'confirmBooking']);
    $router->get('/{page}.html', [SiteController::class, 'templatePage']);

    $router->get('/admin/login', [AdminController::class, 'loginForm']);
    $router->post('/admin/login', [AdminController::class, 'login']);
    $router->post('/admin/logout', [AdminController::class, 'logout'], [$authMiddleware]);

    $router->get('/admin', [AdminController::class, 'dashboard'], [$authMiddleware]);
    $router->get('/admin/{resource}', [AdminController::class, 'list'], [$authMiddleware]);
    $router->post('/admin/{resource}', [AdminController::class, 'store'], [$authMiddleware]);
    $router->put('/admin/{resource}/{id}', [AdminController::class, 'update'], [$authMiddleware]);
    $router->delete('/admin/{resource}/{id}', [AdminController::class, 'destroy'], [$authMiddleware]);
};
