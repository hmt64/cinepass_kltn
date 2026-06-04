<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RapChieu extends Model
{
    protected $table = 'rapchieu';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'dia_chi',
    ];

    public function phongChieus(): HasMany
    {
        return $this->hasMany(PhongChieu::class, 'id_rap');
    }

    public function lichChieus(): HasMany
    {
        return $this->hasMany(LichChieu::class, 'id_rap');
    }
}
