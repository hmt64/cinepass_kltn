<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Showtime extends BaseModel
{
    protected string $table = 'showtimes';
    protected array $fillable = ['movie_id', 'cinema_id', 'room_id', 'show_date', 'show_time', 'start_at', 'end_at', 'status'];
}
