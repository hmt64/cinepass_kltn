<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Booking extends BaseModel
{
    protected string $table = 'bookings';
    protected array $fillable = ['booking_code', 'user_id', 'showtime_id', 'total_amount', 'currency', 'status', 'confirmed_at'];
}
