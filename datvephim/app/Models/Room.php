<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Room extends BaseModel
{
    protected string $table = 'rooms';
    protected array $fillable = ['cinema_id', 'name', 'capacity', 'status'];
}
