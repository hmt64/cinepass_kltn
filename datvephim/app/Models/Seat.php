<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Seat extends BaseModel
{
    protected string $table = 'seats';
    protected array $fillable = ['showtime_id', 'seat_number', 'seat_type', 'price', 'status', 'booked_by_user_id', 'booked_at', 'version'];
}
