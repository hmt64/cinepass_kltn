<?php

namespace App\Services\Admin;

use App\Models\LoaiGhe;
use Illuminate\Support\Facades\Schema;

class SeatPriceService
{
    /** @return list<LoaiGhe> */
    public function all(): array
    {
        if (! Schema::hasTable('loai_ghe')) {
            return [];
        }

        return LoaiGhe::query()
            ->select(['id', 'ten', 'gia', 'ma_tier'])
            ->orderBy('ma_tier')
            ->get()
            ->all();
    }

    public function find(int $id): ?LoaiGhe
    {
        if (! Schema::hasTable('loai_ghe')) {
            return null;
        }

        return LoaiGhe::query()
            ->select(['id', 'ten', 'gia', 'ma_tier'])
            ->find($id);
    }

    public function update(int $id, string $ten, int $gia): void
    {
        LoaiGhe::query()->whereKey($id)->update([
            'ten' => $ten,
            'gia' => max(0, $gia),
        ]);
    }
}
