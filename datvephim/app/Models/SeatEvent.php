<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class SeatEvent extends BaseModel
{
    protected string $table = 'seat_events';
    protected array $fillable = ['showtime_id', 'seat_id', 'seat_number', 'event_type', 'user_id'];
}
