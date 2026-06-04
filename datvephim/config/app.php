<?php

declare(strict_types=1);

return [
    'app_name' => getenv('APP_NAME') ?: 'DatVePhim Admin',
    'auth' => [
        'session_key' => 'auth_user',
    ],
    'admin_resources' => [
        'genres',
        'movies',
        'cinemas',
        'rooms',
        'showtimes',
        'seats',
        'seat_holds',
        'seat_events',
        'bookings',
        'booking_items',
        'tickets',
    ],
];
