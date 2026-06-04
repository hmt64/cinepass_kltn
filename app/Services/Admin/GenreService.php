<?php

namespace App\Services\Admin;

use App\Models\LoaiPhim;
use App\Models\Phim;

class GenreService
{
    /** @return list<LoaiPhim> */
    public function all(): array
    {
        return LoaiPhim::query()->orderBy('id')->get()->all();
    }

    public function find(int $id): ?LoaiPhim
    {
        return LoaiPhim::query()->find($id);
    }

    public function create(string $name): void
    {
        LoaiPhim::query()->create(['name' => $name]);
    }

    public function update(int $id, string $name): void
    {
        LoaiPhim::query()->whereKey($id)->update(['name' => $name]);
    }

    public function delete(int $id): void
    {
        LoaiPhim::query()->whereKey($id)->delete();
    }

    public function countMoviesInGenre(int $genreId): int
    {
        return Phim::query()->where('id_loai', $genreId)->count();
    }
}
