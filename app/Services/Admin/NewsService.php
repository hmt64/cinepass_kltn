<?php

namespace App\Services\Admin;

use App\Models\TinTuc;
use Illuminate\Support\Facades\Schema;

class NewsService
{
    public function tableExists(): bool
    {
        return Schema::hasTable('tin_tuc');
    }

    /** @return list<TinTuc> */
    public function list(): array
    {
        if (! $this->tableExists()) {
            return [];
        }

        return TinTuc::query()
            ->select(['id', 'tieu_de', 'img', 'trich_dan', 'created_at', 'updated_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    public function find(int $id): ?TinTuc
    {
        if (! $this->tableExists()) {
            return null;
        }

        return TinTuc::query()->find($id);
    }

    public function create(string $tieuDe, string $imgFileName, ?string $trichDan, string $noiDung): void
    {
        TinTuc::query()->create([
            'tieu_de' => $tieuDe,
            'img' => $imgFileName !== '' ? $imgFileName : null,
            'trich_dan' => ($trichDan !== null && $trichDan !== '') ? $trichDan : null,
            'noi_dung' => $noiDung,
        ]);
    }

    public function update(int $id, string $tieuDe, ?string $trichDan, string $noiDung, ?string $imgFileName = null): void
    {
        $payload = [
            'tieu_de' => $tieuDe,
            'trich_dan' => ($trichDan !== null && $trichDan !== '') ? $trichDan : null,
            'noi_dung' => $noiDung,
        ];

        if ($imgFileName !== null && $imgFileName !== '') {
            $payload['img'] = $imgFileName;
        }

        TinTuc::query()->whereKey($id)->update($payload);
    }

    public function delete(int $id): void
    {
        $row = TinTuc::query()->find($id);
        if ($row !== null && ! empty($row->img)) {
            $path = public_path('site/imgnews/'.$row->img);
            if (is_file($path)) {
                @unlink($path);
            }
        }

        TinTuc::query()->whereKey($id)->delete();
    }
}
