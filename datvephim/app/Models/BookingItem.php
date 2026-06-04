<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class BookingItem extends BaseModel
{
    protected string $table = 'booking_items';
    protected array $fillable = ['booking_id', 'seat_id', 'seat_number', 'unit_price'];
}
