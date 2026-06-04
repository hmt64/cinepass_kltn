<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoaiPhim extends Model
{
    protected $table = 'loaiphim';

    public $timestamps = false;

    protected $fillable = [
        'name',
    ];

    public function phims(): HasMany
    {
        return $this->hasMany(Phim::class, 'id_loai');
    }
}
