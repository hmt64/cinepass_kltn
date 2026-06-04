<?php

namespace App\Services\Admin;

use App\Models\KhungGioChieu;
use App\Models\Ve;
use Illuminate\Support\Facades\Schema;

class TimeSlotService
{
    /** @return list<object> */
    public function all(): array
    {
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')) {
            return KhungGioChieu::query()
                ->from('khung_gio_chieu as g')
                ->join('lichchieu as l', 'l.id', '=', 'g.id_lich_chieu')
                ->join('phim', 'phim.id', '=', 'l.id_phim')
                ->join('phongchieu as p', 'p.id', '=', 'g.id_phong')
                ->leftJoin('rapchieu as r', 'r.id', '=', 'l.id_rap')
                ->select([
                    'g.*',
                    'l.ngay_chieu',
                    'l.id_rap',
                    'phim.tieu_de',
                    'p.name as ten_phong',
                    'r.name as ten_rap',
                ])
                ->orderBy('l.ngay_chieu')
                ->orderBy('g.thoi_gian_chieu')
                ->orderBy('g.id')
                ->get()
                ->all();
        }

        return KhungGioChieu::query()
            ->from('khung_gio_chieu as g')
            ->join('lichchieu as l', 'l.id', '=', 'g.id_lich_chieu')
            ->join('phim', 'phim.id', '=', 'l.id_phim')
            ->join('phongchieu as p', 'p.id', '=', 'g.id_phong')
            ->select([
                'g.*',
                'l.ngay_chieu',
                'phim.tieu_de',
                'p.name as ten_phong',
            ])
            ->orderBy('l.ngay_chieu')
            ->orderBy('g.thoi_gian_chieu')
            ->orderBy('g.id')
            ->get()
            ->all();
    }

    public function find(int $id): ?KhungGioChieu
    {
        return KhungGioChieu::query()->find($id);
    }

    public function create(int $scheduleId, string $thoiGian, int $roomId): void
    {
        KhungGioChieu::query()->create([
            'id_lich_chieu' => $scheduleId,
            'thoi_gian_chieu' => $thoiGian,
            'id_phong' => $roomId,
        ]);
    }

    public function update(int $id, int $scheduleId, string $thoiGian, int $roomId): void
    {
        KhungGioChieu::query()->whereKey($id)->update([
            'id_lich_chieu' => $scheduleId,
            'thoi_gian_chieu' => $thoiGian,
            'id_phong' => $roomId,
        ]);
    }

    public function delete(int $id): void
    {
        KhungGioChieu::query()->whereKey($id)->delete();
    }

    public function countTickets(int $slotId): int
    {
        return Ve::query()->where('id_thoi_gian_chieu', $slotId)->count();
    }
}
