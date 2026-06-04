<?php

namespace App\Services\Admin;

use App\Models\KhungGioChieu;
use App\Models\PhongChieu;
use Illuminate\Support\Facades\Schema;

class RoomService
{
    /** @return list<object> */
    public function all(): array
    {
        if (Schema::hasColumn('phongchieu', 'id_rap') && Schema::hasTable('rapchieu')) {
            return PhongChieu::query()
                ->from('phongchieu as p')
                ->leftJoin('rapchieu as r', 'r.id', '=', 'p.id_rap')
                ->select(['p.*', 'r.name as ten_rap'])
                ->orderBy('p.id')
                ->get()
                ->all();
        }

        return PhongChieu::query()->orderBy('id')->get()->all();
    }

    public function find(int $id): ?PhongChieu
    {
        return PhongChieu::query()->find($id);
    }

    public function create(string $name, ?int $idRap): void
    {
        $payload = ['name' => $name];
        if (Schema::hasColumn('phongchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }

        PhongChieu::query()->create($payload);
    }

    public function update(int $id, string $name, ?int $idRap): void
    {
        $payload = ['name' => $name];
        if (Schema::hasColumn('phongchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }

        PhongChieu::query()->whereKey($id)->update($payload);
    }

    public function delete(int $id): void
    {
        PhongChieu::query()->whereKey($id)->delete();
    }

    public function countSlotsUsingRoom(int $roomId): int
    {
        return KhungGioChieu::query()->where('id_phong', $roomId)->count();
    }
}
