<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhongChieu extends Model
{
    protected $table = 'phongchieu';

    public $timestamps = false;

    protected $fillable = [
        'id_rap',
        'name',
    ];

    protected function casts(): array
    {
        return [
            'id_rap' => 'integer',
        ];
    }

    public function rapChieu(): BelongsTo
    {
        return $this->belongsTo(RapChieu::class, 'id_rap');
    }

    public function khungGioChieus(): HasMany
    {
        return $this->hasMany(KhungGioChieu::class, 'id_phong');
    }
}
