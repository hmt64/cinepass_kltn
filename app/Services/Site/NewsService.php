<?php

namespace App\Services\Site;

use App\Models\TinTuc;
use Illuminate\Support\Facades\Schema;

class NewsService
{
    public function tableExists(): bool
    {
        return Schema::hasTable('tin_tuc');
    }

    /** @return list<TinTuc> */
    public function listArticles(): array
    {
        if (! $this->tableExists()) {
            return [];
        }

        return TinTuc::query()
            ->select(['id', 'tieu_de', 'trich_dan', 'img', 'created_at'])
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
}
