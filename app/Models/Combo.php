<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Combo extends Model
{
    protected $table = 'combo';

    protected $fillable = [
        'slug',
        'ten',
        'mo_ta',
        'gia',
        'thu_tu',
    ];

    protected function casts(): array
    {
        return [
            'gia' => 'integer',
            'thu_tu' => 'integer',
        ];
    }
}
