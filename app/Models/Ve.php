<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ve extends Model
{
    protected $table = 've';

    public $timestamps = false;

    protected $fillable = [
        'id_phim',
        'id_thoi_gian_chieu',
        'id_ngay_chieu',
        'id_tk',
        'ghe',
        'combo',
        'price',
        'id_hd',
        'trang_thai',
        'ngay_dat',
        'cho_thanh_toan_den',
    ];

    protected function casts(): array
    {
        return [
            'id_phim' => 'integer',
            'id_thoi_gian_chieu' => 'integer',
            'id_ngay_chieu' => 'integer',
            'id_tk' => 'integer',
            'id_hd' => 'integer',
            'trang_thai' => 'integer',
            'ngay_dat' => 'datetime',
            'cho_thanh_toan_den' => 'datetime',
        ];
    }

    public function phim(): BelongsTo
    {
        return $this->belongsTo(Phim::class, 'id_phim');
    }

    public function khungGioChieu(): BelongsTo
    {
        return $this->belongsTo(KhungGioChieu::class, 'id_thoi_gian_chieu');
    }

    public function lichChieu(): BelongsTo
    {
        return $this->belongsTo(LichChieu::class, 'id_ngay_chieu');
    }

    public function taiKhoan(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'id_tk');
    }

    public function hoaDon(): BelongsTo
    {
        return $this->belongsTo(HoaDon::class, 'id_hd');
    }
}
