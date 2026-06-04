<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TinTuc extends Model
{
    protected $table = 'tin_tuc';

    protected $fillable = [
        'tieu_de',
        'img',
        'trich_dan',
        'noi_dung',
    ];
}
