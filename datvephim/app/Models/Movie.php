<?php

declare(strict_types=1);

namespace App\Models;

use Core\BaseModel;

final class Movie extends BaseModel
{
    protected string $table = 'movies';
    protected array $fillable = ['genre_id', 'name', 'director', 'actors', 'description', 'thumbnail', 'trailer_url', 'release_date', 'duration', 'country', 'age_rating', 'status'];
}
