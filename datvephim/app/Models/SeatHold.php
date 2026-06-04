<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class SeatHold extends BaseModel
{
    protected string $table = 'seat_holds';
    protected array $fillable = ['showtime_id', 'seat_id', 'user_id', 'expires_at', 'status'];
}
