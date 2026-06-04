<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaiKhoan extends Model
{
    public const VAI_TRO_KHACH = 0;

    public const VAI_TRO_NHAN_VIEN = 1;

    public const VAI_TRO_ADMIN = 2;

    protected $table = 'taikhoan';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'user',
        'pass',
        'email',
        'phone',
        'dia_chi',
        'vai_tro',
        'img',
    ];

    protected $hidden = [
        'pass',
    ];

    protected function casts(): array
    {
        return [
            'vai_tro' => 'integer',
        ];
    }

    public function ves(): HasMany
    {
        return $this->hasMany(Ve::class, 'id_tk');
    }

    public function binhLuans(): HasMany
    {
        return $this->hasMany(BinhLuan::class, 'id_user');
    }
}
