<?php

namespace App\Services\Admin;

use App\Models\LoaiPhim;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\RapChieu;
use App\Models\TaiKhoan;
use App\Models\Ve;
use Illuminate\Support\Facades\Schema;

class DashboardService
{
    /** @return array<string, int> */
    public function counts(): array
    {
        return [
            'movies' => Phim::query()->count(),
            'genres' => LoaiPhim::query()->count(),
            'customers' => TaiKhoan::query()->where('vai_tro', TaiKhoan::VAI_TRO_KHACH)->count(),
            'tickets' => Ve::query()->whereIn('trang_thai', [1, 2, 4])->count(),
            'raps' => Schema::hasTable('rapchieu') ? RapChieu::query()->count() : 0,
            'rooms' => PhongChieu::query()->count(),
        ];
    }
}
