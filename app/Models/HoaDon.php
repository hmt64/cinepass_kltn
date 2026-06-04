<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HoaDon extends Model
{
    protected $table = 'hoa_don';

    public $timestamps = false;

    protected $fillable = [
        'ngay_tt',
        'trang_thai',
        'thanh_tien',
    ];

    protected function casts(): array
    {
        return [
            'ngay_tt' => 'datetime',
            'trang_thai' => 'integer',
            'thanh_tien' => 'integer',
        ];
    }

    public function ves(): HasMany
    {
        return $this->hasMany(Ve::class, 'id_hd');
    }
}
