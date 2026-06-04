<?php

declare(strict_types=1);

use App\Controllers\ApiController;
use Core\Auth;
use Core\Router;

return static function (Router $router): void {
    $authMiddleware = static function (): bool {
        if (Auth::check()) {
            return true;
        }

        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => 'Unauthenticated']);
        return false;
    };

    $router->post('/api/login', [ApiController::class, 'login']);
    $router->post('/api/chat', [ApiController::class, 'chat']);
    $router->post('/api/chat/reset', [ApiController::class, 'chatReset']);
    $router->get('/api/me', [ApiController::class, 'me'], [$authMiddleware]);
    $router->get('/api/{resource}', [ApiController::class, 'list'], [$authMiddleware]);
    $router->post('/api/{resource}', [ApiController::class, 'store'], [$authMiddleware]);
    $router->put('/api/{resource}/{id}', [ApiController::class, 'update'], [$authMiddleware]);
    $router->delete('/api/{resource}/{id}', [ApiController::class, 'destroy'], [$authMiddleware]);
};
