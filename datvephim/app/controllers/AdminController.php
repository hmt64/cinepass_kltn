<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CrudService;
use Core\Auth;

final class AdminController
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

    public function loginForm(): void
    {
        if (Auth::check()) {
            header('Location: ' . url('/admin'));
            return;
        }

        require BASE_PATH . '/resources/views/admin/login.php';
    }

    public function login(): void
    {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = $this->service->findUserForLogin($identity);

        if (!$user || !$this->service->verifyPassword($user, $password)) {
            $_SESSION['error'] = 'Thong tin dang nhap khong dung.';
            header('Location: ' . url('/admin/login'));
            return;
        }

        if (($user['role'] ?? 'customer') !== 'admin') {
            $_SESSION['error'] = 'Tai khoan khong co quyen truy cap admin.';
            header('Location: ' . url('/admin/login'));
            return;
        }

        Auth::login($user);
        header('Location: ' . url('/admin'));
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: ' . url('/admin/login'));
    }

    public function dashboard(): void
    {
        $resources = array_keys($this->models);
        require BASE_PATH . '/resources/views/admin/dashboard.php';
    }

    public function list(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            http_response_code(404);
            echo 'Resource not found';
            return;
        }

        $rows = $this->service->all($model);
        $resource = $params['resource'];
        require BASE_PATH . '/resources/views/admin/crud.php';
    }

    public function store(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            http_response_code(404);
            return;
        }

        $this->service->create($model, $this->normalizePayload($_POST));
        header('Location: ' . url('/admin/' . $params['resource']));
    }

    public function update(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            http_response_code(404);
            return;
        }

        $this->service->update($model, (int) $params['id'], $this->normalizePayload($_POST));
        header('Location: ' . url('/admin/' . $params['resource']));
    }

    public function destroy(array $params): void
    {
        $model = $this->resolveModel($params['resource'] ?? '');
        if (!$model) {
            http_response_code(404);
            return;
        }

        $this->service->delete($model, (int) $params['id']);
        header('Location: ' . url('/admin/' . $params['resource']));
    }

    private function resolveModel(string $resource): ?object
    {
        if (!isset($this->models[$resource])) {
            return null;
        }

        $class = $this->models[$resource];
        return new $class();
    }

    private function normalizePayload(array $payload): array
    {
        if (!empty($payload['_raw_payload'])) {
            $raw = str_replace(';', PHP_EOL, (string) $payload['_raw_payload']);
            $lines = array_filter(array_map('trim', explode(PHP_EOL, $raw)));
            $data = [];
            foreach ($lines as $line) {
                $parts = explode('=', $line, 2);
                if (count($parts) !== 2) {
                    continue;
                }
                $key = trim($parts[0]);
                $value = trim($parts[1]);
                if ($key !== '') {
                    $data[$key] = $value;
                }
            }
            return $data;
        }

        unset($payload['_method']);
        return $payload;
    }
}
