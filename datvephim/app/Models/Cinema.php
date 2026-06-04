<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Cinema extends BaseModel
{
    protected string $table = 'cinemas';
    protected array $fillable = ['name', 'address', 'city', 'status'];
}
