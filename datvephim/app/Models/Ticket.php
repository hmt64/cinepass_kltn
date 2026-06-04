<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Ticket extends BaseModel
{
    protected string $table = 'tickets';
    protected array $fillable = ['booking_id', 'booking_item_id', 'ticket_code', 'qr_payload', 'status', 'issued_at'];
}
