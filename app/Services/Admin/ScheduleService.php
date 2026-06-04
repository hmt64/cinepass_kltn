<?php

namespace App\Services\Admin;

use App\Models\KhungGioChieu;
use App\Models\LichChieu;
use App\Models\PhongChieu;
use Illuminate\Support\Facades\Schema;

class ScheduleService
{
    /** @return list<object> */
    public function all(): array
    {
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')) {
            return LichChieu::query()
                ->from('lichchieu as l')
                ->join('phim', 'phim.id', '=', 'l.id_phim')
                ->leftJoin('rapchieu as r', 'r.id', '=', 'l.id_rap')
                ->select(['l.*', 'phim.tieu_de', 'r.name as ten_rap'])
                ->orderByDesc('l.ngay_chieu')
                ->orderByDesc('l.id')
                ->get()
                ->all();
        }

        return LichChieu::query()
            ->from('lichchieu as l')
            ->join('phim', 'phim.id', '=', 'l.id_phim')
            ->select(['l.*', 'phim.tieu_de'])
            ->orderByDesc('l.ngay_chieu')
            ->orderByDesc('l.id')
            ->get()
            ->all();
    }

    public function find(int $id): ?LichChieu
    {
        return LichChieu::query()->find($id);
    }

    public function create(int $movieId, string $ngayChieu, ?int $idRap = null): void
    {
        $payload = [
            'id_phim' => $movieId,
            'ngay_chieu' => $ngayChieu,
        ];
        if (Schema::hasColumn('lichchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }

        LichChieu::query()->create($payload);
    }

    public function update(int $id, int $movieId, string $ngayChieu, ?int $idRap = null): void
    {
        if ($this->countSlots($id) > 0 && Schema::hasColumn('lichchieu', 'id_rap')) {
            $row = $this->find($id);
            $idRap = $row !== null && $row->id_rap !== null ? (int) $row->id_rap : null;
        }

        $payload = [
            'id_phim' => $movieId,
            'ngay_chieu' => $ngayChieu,
        ];
        if (Schema::hasColumn('lichchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }

        LichChieu::query()->whereKey($id)->update($payload);
    }

    public function delete(int $id): void
    {
        LichChieu::query()->whereKey($id)->delete();
    }

    public function countSlots(int $scheduleId): int
    {
        return KhungGioChieu::query()->where('id_lich_chieu', $scheduleId)->count();
    }

    /** @return list<PhongChieu> */
    public function roomsForSchedule(int $scheduleId): array
    {
        $sch = $this->find($scheduleId);
        if ($sch === null) {
            return [];
        }

        if (Schema::hasColumn('lichchieu', 'id_rap') && Schema::hasColumn('phongchieu', 'id_rap')) {
            $rid = (int) ($sch->id_rap ?? 0);
            if ($rid > 0) {
                return PhongChieu::query()->where('id_rap', $rid)->orderBy('id')->get()->all();
            }
        }

        return PhongChieu::query()->orderBy('id')->get()->all();
    }

    public function roomBelongsToScheduleRap(int $roomId, int $scheduleId): bool
    {
        if (! Schema::hasColumn('lichchieu', 'id_rap') || ! Schema::hasColumn('phongchieu', 'id_rap')) {
            return true;
        }

        $sch = $this->find($scheduleId);
        $room = PhongChieu::query()->find($roomId);
        if ($sch === null || $room === null) {
            return false;
        }

        $sr = (int) ($sch->id_rap ?? 0);
        $rr = (int) ($room->id_rap ?? 0);
        if ($sr === 0) {
            return true;
        }

        return $sr === $rr;
    }
}
