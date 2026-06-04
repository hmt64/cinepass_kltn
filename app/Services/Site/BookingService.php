<?php

namespace App\Services\Site;

use App\Models\Combo;
use App\Models\HoaDon;
use App\Models\KhungGioChieu;
use App\Models\LoaiGhe;
use App\Models\Phim;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class BookingService
{
    public function bookingSummary(int $movieId, int $scheduleId, int $slotId): ?object
    {
        $query = Phim::query()
            ->join('lichchieu', 'phim.id', '=', 'lichchieu.id_phim')
            ->join('khung_gio_chieu', 'lichchieu.id', '=', 'khung_gio_chieu.id_lich_chieu')
            ->join('phongchieu', 'phongchieu.id', '=', 'khung_gio_chieu.id_phong')
            ->where('phim.id', $movieId)
            ->where('lichchieu.id', $scheduleId)
            ->where('khung_gio_chieu.id', $slotId);

        if (Schema::hasColumn('lichchieu', 'id_rap') && Schema::hasColumn('phongchieu', 'id_rap')) {
            $query->where(function ($q) {
                $q->whereNull('lichchieu.id_rap')
                    ->orWhereColumn('phongchieu.id_rap', 'lichchieu.id_rap');
            });
        }

        return $query->select([
            'phim.id as id_phim',
            'phim.tieu_de',
            'lichchieu.ngay_chieu',
            'khung_gio_chieu.thoi_gian_chieu',
            'lichchieu.id as id_lichchieu',
            'khung_gio_chieu.id as id_gio',
        ])->first();
    }

    /** @return array<string, 'paid'|'held'> */
    public function seatHoldStatusByCode(int $slotId, int $scheduleId, int $movieId): array
    {
        $rows = Ve::query()
            ->join('khung_gio_chieu', 've.id_thoi_gian_chieu', '=', 'khung_gio_chieu.id')
            ->join('lichchieu', 'lichchieu.id', '=', 'khung_gio_chieu.id_lich_chieu')
            ->whereIn('ve.trang_thai', [0, 1, 2])
            ->where('ve.id_thoi_gian_chieu', $slotId)
            ->where('lichchieu.id', $scheduleId)
            ->where('lichchieu.id_phim', $movieId)
            ->select(['ve.ghe', 've.trang_thai'])
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $st = (int) $row->trang_thai;
            $type = in_array($st, [1, 2], true) ? 'paid' : 'held';
            foreach (explode(',', (string) $row->ghe) as $seat) {
                $seat = strtoupper(trim($seat));
                if ($seat === '') {
                    continue;
                }
                if (! isset($map[$seat]) || $type === 'paid') {
                    $map[$seat] = $type;
                }
            }
        }

        return $map;
    }

    /** @return list<string> */
    public function lockedSeatCodes(int $slotId, int $scheduleId, int $movieId): array
    {
        return array_keys($this->seatHoldStatusByCode($slotId, $scheduleId, $movieId));
    }

    public function ticketsForCustomer(int $userId): array
    {
        return Ve::query()
            ->from('ve as v')
            ->leftJoin('khung_gio_chieu', 'khung_gio_chieu.id', '=', 'v.id_thoi_gian_chieu')
            ->leftJoin('taikhoan', 'taikhoan.id', '=', 'v.id_tk')
            ->leftJoin('phim', 'phim.id', '=', 'v.id_phim')
            ->leftJoin('lichchieu', 'lichchieu.id', '=', 'v.id_ngay_chieu')
            ->leftJoin('phongchieu', 'phongchieu.id', '=', 'khung_gio_chieu.id_phong')
            ->whereIn('v.trang_thai', [1, 2, 3, 4])
            ->where('v.id_tk', $userId)
            ->select([
                'v.id',
                'phim.tieu_de',
                'lichchieu.ngay_chieu',
                'khung_gio_chieu.thoi_gian_chieu',
                'taikhoan.name',
                'v.ghe',
                'v.price',
                'v.ngay_dat',
                'v.combo',
                'v.trang_thai',
                'phongchieu.name as tenphong',
            ])
            ->orderByDesc('v.id')
            ->get()
            ->all();
    }

    public function ticketDetail(int $ticketId): ?Ve
    {
        $query = Ve::query()
            ->from('ve as v')
            ->leftJoin('taikhoan', 'taikhoan.id', '=', 'v.id_tk')
            ->leftJoin('khung_gio_chieu', 'khung_gio_chieu.id', '=', 'v.id_thoi_gian_chieu')
            ->leftJoin('phim', 'phim.id', '=', 'v.id_phim')
            ->leftJoin('lichchieu', 'lichchieu.id', '=', 'khung_gio_chieu.id_lich_chieu')
            ->leftJoin('phongchieu', 'phongchieu.id', '=', 'khung_gio_chieu.id_phong')
            ->where('v.id', $ticketId)
            ->select([
                'v.id',
                'v.id_tk',
                'phim.tieu_de',
                'lichchieu.ngay_chieu',
                'v.price',
                'v.ngay_dat',
                'v.ghe',
                'v.combo',
                'taikhoan.name',
                'khung_gio_chieu.thoi_gian_chieu',
                'v.id_hd',
                'v.trang_thai',
                'phongchieu.name as tenphong',
            ]);

        if (Schema::hasColumn('ve', 'cho_thanh_toan_den')) {
            $query->addSelect('v.cho_thanh_toan_den');
        }

        return $query->first();
    }

    public function paymentDeadlineForTicket(object $ticket): Carbon
    {
        $minutes = (int) config('cinepass.booking_payment_timeout_minutes', 4);
        if (Schema::hasColumn('ve', 'cho_thanh_toan_den') && ! empty($ticket->cho_thanh_toan_den ?? null)) {
            return Carbon::parse($ticket->cho_thanh_toan_den);
        }

        return Carbon::parse($ticket->ngay_dat)->addMinutes($minutes);
    }

    public function cancelPendingIfExpired(int $veId, int $userId): bool
    {
        $ticket = Ve::query()->find($veId);
        if ($ticket === null || (int) $ticket->id_tk !== $userId || (int) $ticket->trang_thai !== 0) {
            return false;
        }

        if (now()->lte($this->paymentDeadlineForTicket($ticket))) {
            return false;
        }

        $ticket->update(['trang_thai' => 3]);
        if ((int) $ticket->id_hd > 0) {
            HoaDon::query()->whereKey($ticket->id_hd)->delete();
        }

        return true;
    }

    public function cancelTicket(int $ticketId): void
    {
        Ve::query()->whereKey($ticketId)->update(['trang_thai' => 3]);
    }

    public function createInvoice(string $paidAt, float|int|string $amount): int
    {
        return (int) HoaDon::query()->create([
            'ngay_tt' => $paidAt,
            'thanh_tien' => $amount,
        ])->id;
    }

    public function seatUnitPrice(string $place): ?int
    {
        $letter = strtoupper(substr($place, 0, 1));
        $num = (int) substr($place, 1);
        $rows = config('cinepass.seat_rows', []);
        if (! isset($rows[$letter])) {
            return null;
        }
        foreach ($rows[$letter] as $pair) {
            if (count($pair) >= 2 && (int) $pair[0] === $num) {
                return $this->resolveTierPrice((int) $pair[1]);
            }
        }

        return null;
    }

    /** @return array<int, int> */
    public function seatTierPriceMap(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        if (Schema::hasTable('loai_ghe')) {
            $cache = LoaiGhe::query()
                ->pluck('gia', 'ma_tier')
                ->map(fn ($gia) => (int) $gia)
                ->all();

            return $cache;
        }

        return $cache = [];
    }

    private function resolveTierPrice(int $configValue): int
    {
        $map = $this->seatTierPriceMap();

        return $map[$configValue] ?? $configValue;
    }

    public function seatRowsWithPrices(): array
    {
        $rows = config('cinepass.seat_rows', []);
        $map = $this->seatTierPriceMap();
        $out = [];
        foreach ($rows as $letter => $list) {
            $out[$letter] = array_map(function ($pair) use ($map) {
                if (is_array($pair) && count($pair) >= 2) {
                    $price = $map[(int) $pair[1]] ?? (int) $pair[1];

                    return [$pair[0], $price];
                }

                return $pair;
            }, $list);
        }

        return $out;
    }

    /** @return list<object> */
    public function activeCombos(): array
    {
        if (Schema::hasTable('combo')) {
            return Combo::query()
                ->select(['id', 'slug', 'ten', 'mo_ta', 'gia', 'thu_tu'])
                ->orderBy('thu_tu')
                ->orderBy('id')
                ->get()
                ->all();
        }

        $out = [];
        foreach ((array) config('cinepass.combos', []) as $i => $c) {
            $out[] = (object) [
                'id' => $i + 1,
                'slug' => $c['key'] ?? ('item_'.$i),
                'ten' => $c['name'] ?? '',
                'mo_ta' => $c['desc'] ?? '',
                'gia' => (int) ($c['price'] ?? 0),
                'thu_tu' => $i,
            ];
        }

        return $out;
    }

    public function createTicket(
        float|int|string $price,
        string $bookedAt,
        string $seats,
        int $userId,
        int $slotId,
        int $invoiceId,
        int $scheduleId,
        int $movieId,
        ?string $combo,
        int $trangThai = 0,
        ?string $choThanhToanDen = null
    ): int {
        $payload = [
            'price' => (string) $price,
            'ngay_dat' => $bookedAt,
            'ghe' => $seats,
            'id_tk' => $userId,
            'id_thoi_gian_chieu' => $slotId,
            'id_hd' => $invoiceId,
            'id_ngay_chieu' => $scheduleId,
            'id_phim' => $movieId,
            'combo' => $combo ?? '',
            'trang_thai' => $trangThai,
        ];

        if (Schema::hasColumn('ve', 'cho_thanh_toan_den') && $choThanhToanDen !== null && $choThanhToanDen !== '') {
            $payload['cho_thanh_toan_den'] = $choThanhToanDen;
        }

        return (int) Ve::query()->create($payload)->id;
    }

    public function markPaidAfterTransfer(int $veId, int $userId): bool
    {
        $ticket = Ve::query()->find($veId);
        if ($ticket === null || (int) $ticket->id_tk !== $userId || (int) $ticket->trang_thai !== 0) {
            return false;
        }

        $now = now()->format('Y-m-d H:i:s');
        $update = [
            'trang_thai' => 1,
            'ngay_dat' => $now,
        ];
        if (Schema::hasColumn('ve', 'cho_thanh_toan_den')) {
            $update['cho_thanh_toan_den'] = null;
        }
        $ticket->update($update);

        if ((int) $ticket->id_hd > 0) {
            HoaDon::query()->whereKey($ticket->id_hd)->update(['ngay_tt' => $now]);
        }

        return true;
    }
}
