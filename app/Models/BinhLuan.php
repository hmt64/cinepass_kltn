<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BinhLuan extends Model
{
    protected $table = 'binhluan';

    public $timestamps = false;

    protected $fillable = [
        'id_phim',
        'id_user',
        'noidung',
        'ngaybinhluan',
    ];

    public function phim(): BelongsTo
    {
        return $this->belongsTo(Phim::class, 'id_phim');
    }

    public function taiKhoan(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'id_user');
    }
}
