<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LichChieu extends Model
{
    protected $table = 'lichchieu';

    public $timestamps = false;

    protected $fillable = [
        'id_phim',
        'id_rap',
        'ngay_chieu',
    ];

    protected function casts(): array
    {
        return [
            'ngay_chieu' => 'date',
            'id_rap' => 'integer',
        ];
    }

    public function phim(): BelongsTo
    {
        return $this->belongsTo(Phim::class, 'id_phim');
    }

    public function rapChieu(): BelongsTo
    {
        return $this->belongsTo(RapChieu::class, 'id_rap');
    }

    public function khungGioChieus(): HasMany
    {
        return $this->hasMany(KhungGioChieu::class, 'id_lich_chieu');
    }

    public function ves(): HasMany
    {
        return $this->hasMany(Ve::class, 'id_ngay_chieu');
    }
}
