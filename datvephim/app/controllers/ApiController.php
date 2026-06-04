<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ChatbotService;
use App\Services\CrudService;
use Core\Auth;

final class ApiController
{
    private CrudService $service;
    private array $models;

    public function __construct()
    {
        $this->service = new CrudService();
        $this->models = [
            'genres' => \App\Models\Genre::class,
            'movies' => \App\Models\Movie::class,
            'cinemas' => \App\Models\Cinema::class,
            'rooms' => \App\Models\Room::class,
            'showtimes' => \App\Models\Showtime::class,
            'seats' => \App\Models\Seat::class,
            'seat_holds' => \App\Models\SeatHold::class,
            'seat_events' => \App\Models\SeatEvent::class,
            'bookings' => \App\Models\Booking::class,
            'booking_items' => \App\Models\BookingItem::class,
            'tickets' => \App\Models\Ticket::class,
        ];
    }

    public function login(): void
    {
        $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $identity = trim((string) ($payload['identity'] ?? ''));
        $password = (string) ($payload['password'] ?? '');
        $user = $this->service->findUserForLogin($identity);

        if (!$user || !$this->service->verifyPassword($user, $password)) {
            $this->json(['message' => 'Unauthorized'], 401);
            return;
        }

        Auth::login($user);
        $this->json(['message' => 'OK', 'user' => $user]);
    }

    public function me(): void
    {
        $this->json(['user' => Auth::user()]);
    }

    public function chat(): void
    {
        $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $message = trim((string) ($payload['message'] ?? ''));
        $sessionId = trim((string) ($payload['session_id'] ?? session_id()));
        $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : null;

        $bot = new ChatbotService();
        $result = $bot->handle($message, $sessionId !== '' ? $sessionId : session_id(), $userId);
        $this->json($result);
    }

    public function chatReset(): void
    {
        $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $sessionId = trim((string) ($payload['session_id'] ?? session_id()));
        $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : null;

        $bot = new ChatbotService();
        $bot->resetMemory($sessionId !== '' ? $sessionId : session_id(), $userId);
        $this->json(['ok' => true]);
    }

    public function list(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            $this->json(['message' => 'Resource not found'], 404);
            return;
        }

        $this->json($this->service->all($model));
    }

    public function store(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            $this->json(['message' => 'Resource not found'], 404);
            return;
        }
        $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $id = $this->service->create($model, $payload);
        $this->json(['id' => $id], 201);
    }

    public function update(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            $this->json(['message' => 'Resource not found'], 404);
            return;
        }
        $payload = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $ok = $this->service->update($model, (int) $params['id'], $payload);
        $this->json(['updated' => $ok]);
    }

    public function destroy(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            $this->json(['message' => 'Resource not found'], 404);
            return;
        }
        $ok = $this->service->delete($model, (int) $params['id']);
        $this->json(['deleted' => $ok]);
    }

    private function resolveModel(string $resource): ?object
    {
        if (!isset($this->models[$resource])) {
            return null;
        }

        $class = $this->models[$resource];
        return new $class();
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
