<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoaiGhe extends Model
{
    protected $table = 'loai_ghe';

    public $timestamps = false;

    protected $fillable = [
        'ten',
        'gia',
        'ma_tier',
    ];

    protected function casts(): array
    {
        return [
            'gia' => 'integer',
            'ma_tier' => 'integer',
        ];
    }
}
