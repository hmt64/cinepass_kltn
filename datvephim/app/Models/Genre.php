<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Genre extends BaseModel
{
    protected string $table = 'genres';
    protected array $fillable = ['name', 'description', 'status'];
}
