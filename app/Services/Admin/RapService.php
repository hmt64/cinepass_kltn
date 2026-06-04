<?php

namespace App\Services\Admin;

use App\Models\PhongChieu;
use App\Models\RapChieu;
use Illuminate\Support\Facades\Schema;

class RapService
{
    /** @return list<RapChieu> */
    public function all(): array
    {
        if (! Schema::hasTable('rapchieu')) {
            return [];
        }

        return RapChieu::query()->orderBy('id')->get()->all();
    }

    public function find(int $id): ?RapChieu
    {
        if (! Schema::hasTable('rapchieu')) {
            return null;
        }

        return RapChieu::query()->find($id);
    }

    public function create(string $name, ?string $diaChi): void
    {
        RapChieu::query()->create([
            'name' => $name,
            'dia_chi' => ($diaChi !== null && $diaChi !== '') ? $diaChi : null,
        ]);
    }

    public function update(int $id, string $name, ?string $diaChi): void
    {
        RapChieu::query()->whereKey($id)->update([
            'name' => $name,
            'dia_chi' => ($diaChi !== null && $diaChi !== '') ? $diaChi : null,
        ]);
    }

    public function delete(int $id): void
    {
        RapChieu::query()->whereKey($id)->delete();
    }

    public function countRooms(int $rapId): int
    {
        if (! Schema::hasColumn('phongchieu', 'id_rap')) {
            return 0;
        }

        return PhongChieu::query()->where('id_rap', $rapId)->count();
    }
}
