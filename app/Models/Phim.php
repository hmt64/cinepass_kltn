<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Phim extends Model
{
    protected $table = 'phim';

    public $timestamps = false;

    protected $fillable = [
        'tieu_de',
        'daodien',
        'dienvien',
        'img',
        'mo_ta',
        'date_phat_hanh',
        'thoi_luong_phim',
        'id_loai',
        'quoc_gia',
        'gia_han_tuoi',
        'link_trailer',
    ];

    protected function casts(): array
    {
        return [
            'date_phat_hanh' => 'date',
            'thoi_luong_phim' => 'integer',
            'id_loai' => 'integer',
            'gia_han_tuoi' => 'integer',
        ];
    }

    public function loaiPhim(): BelongsTo
    {
        return $this->belongsTo(LoaiPhim::class, 'id_loai');
    }

    public function lichChieus(): HasMany
    {
        return $this->hasMany(LichChieu::class, 'id_phim');
    }

    public function ves(): HasMany
    {
        return $this->hasMany(Ve::class, 'id_phim');
    }

    public function binhLuans(): HasMany
    {
        return $this->hasMany(BinhLuan::class, 'id_phim');
    }
}
