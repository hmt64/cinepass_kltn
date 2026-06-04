<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KhungGioChieu extends Model
{
    protected $table = 'khung_gio_chieu';

    public $timestamps = false;

    protected $fillable = [
        'id_lich_chieu',
        'id_phong',
        'thoi_gian_chieu',
    ];

    public function lichChieu(): BelongsTo
    {
        return $this->belongsTo(LichChieu::class, 'id_lich_chieu');
    }

    public function phongChieu(): BelongsTo
    {
        return $this->belongsTo(PhongChieu::class, 'id_phong');
    }

    public function ves(): HasMany
    {
        return $this->hasMany(Ve::class, 'id_thoi_gian_chieu');
    }
}
