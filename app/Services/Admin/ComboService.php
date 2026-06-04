<?php

namespace App\Services\Admin;

use App\Models\Combo;
use Illuminate\Support\Facades\Schema;

class ComboService
{
    /** @return list<Combo> */
    public function all(): array
    {
        if (! Schema::hasTable('combo')) {
            return [];
        }

        return Combo::query()
            ->orderBy('thu_tu')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function find(int $id): ?Combo
    {
        if (! Schema::hasTable('combo')) {
            return null;
        }

        return Combo::query()->find($id);
    }

    public function slugTaken(string $slug, ?int $exceptId = null): bool
    {
        $query = Combo::query()->where('slug', $slug);
        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }

    public function create(string $slug, string $ten, ?string $moTa, int $gia, int $thuTu): void
    {
        Combo::query()->create([
            'slug' => $slug,
            'ten' => $ten,
            'mo_ta' => ($moTa !== null && $moTa !== '') ? $moTa : null,
            'gia' => max(0, $gia),
            'thu_tu' => max(0, $thuTu),
        ]);
    }

    public function update(int $id, string $slug, string $ten, ?string $moTa, int $gia, int $thuTu): void
    {
        Combo::query()->whereKey($id)->update([
            'slug' => $slug,
            'ten' => $ten,
            'mo_ta' => ($moTa !== null && $moTa !== '') ? $moTa : null,
            'gia' => max(0, $gia),
            'thu_tu' => max(0, $thuTu),
        ]);
    }

    public function delete(int $id): void
    {
        Combo::query()->whereKey($id)->delete();
    }
}
