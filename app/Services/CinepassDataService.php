<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CinepassDataService
{
    /** Danh sách tin (không tải nội dung dài). @return list<object> */
    public function newsArticles(): array
    {
        if (! Schema::hasTable('tin_tuc')) {
            return [];
        }

        return DB::select('
            SELECT id, tieu_de, trich_dan, img, created_at
            FROM tin_tuc
            ORDER BY created_at DESC, id DESC
        ');
    }

    public function newsArticle(int $id): ?object
    {
        if (! Schema::hasTable('tin_tuc')) {
            return null;
        }

        return DB::selectOne('SELECT * FROM tin_tuc WHERE id = ?', [$id]);
    }

    public function allGenres(): array
    {
        return DB::select('SELECT * FROM loaiphim WHERE 1 ORDER BY id ASC');
    }

    public function hotMovies(): array
    {
        return DB::select('
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                   loaiphim.name, p.quoc_gia, p.gia_han_tuoi, COUNT(v.id) AS tong_so_ve
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            LEFT JOIN ve v ON v.id_phim = p.id
            WHERE v.trang_thai IN (1, 2, 4)
            GROUP BY p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                     loaiphim.name, p.quoc_gia, p.gia_han_tuoi
            ORDER BY tong_so_ve DESC
            LIMIT 6
        ');
    }

    public function comingSoonMovies(): array
    {
        return DB::select('
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                   loaiphim.name, p.quoc_gia, p.gia_han_tuoi
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            WHERE p.date_phat_hanh > CURDATE()
        ');
    }

    public function nowShowingMovies(): array
    {
        return DB::select('
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                   loaiphim.name, p.quoc_gia, p.gia_han_tuoi
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            WHERE p.date_phat_hanh < CURDATE()
        ');
    }

    public function countAllMovies(): int
    {
        return (int) DB::table('phim')->count();
    }

    public function paginatedMovies(int $page = 1, int $perPage = 8): array
    {
        $offset = max(0, ($page - 1) * $perPage);

        return DB::select('
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                   loaiphim.name, p.quoc_gia, p.gia_han_tuoi, p.link_trailer
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            WHERE 1
            ORDER BY p.id ASC
            LIMIT ? OFFSET ?
        ', [$perPage, $offset]);
    }

    public function searchMovies(string $keyword, int $genreId = 0): array
    {
        $sql = '
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                   loaiphim.name, p.quoc_gia, p.gia_han_tuoi, p.link_trailer
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            WHERE 1 = 1
        ';
        $bindings = [];
        if ($keyword !== '') {
            $sql .= ' AND p.tieu_de LIKE ?';
            $bindings[] = '%'.$keyword.'%';
        }
        if ($genreId > 0) {
            $sql .= ' AND p.id_loai = ?';
            $bindings[] = $genreId;
        }
        $sql .= ' ORDER BY p.id DESC';

        return DB::select($sql, $bindings);
    }

    public function genreName(int $genreId): ?string
    {
        $row = DB::selectOne('SELECT name FROM loaiphim WHERE id = ?', [$genreId]);

        return $row?->name;
    }

    public function movie(int $id): ?object
    {
        return DB::selectOne('
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.mo_ta, p.date_phat_hanh, p.thoi_luong_phim,
                   loaiphim.name, p.quoc_gia, p.gia_han_tuoi, p.link_trailer
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            WHERE p.id = ?
        ', [$id]);
    }

    public function schedulesForMovie(int $movieId): array
    {
        return DB::select('
            SELECT l.id, l.ngay_chieu, phim.tieu_de
            FROM lichchieu l
            LEFT JOIN phim ON phim.id = l.id_phim
            WHERE l.id_phim = ?
            ORDER BY l.ngay_chieu ASC
        ', [$movieId]);
    }

    public function timeSlotsForSchedule(int $scheduleId): array
    {
        return DB::select('
            SELECT g.id, g.id_lich_chieu, g.thoi_gian_chieu, lichchieu.ngay_chieu, g.id_phong
            FROM khung_gio_chieu g
            INNER JOIN lichchieu ON lichchieu.id = g.id_lich_chieu
            INNER JOIN phongchieu ON phongchieu.id = g.id_phong
            WHERE lichchieu.id = ?
        ', [$scheduleId]);
    }

    public function bookingSummary(int $movieId, int $scheduleId, int $slotId): ?object
    {
        return DB::selectOne('
            SELECT phim.id AS id_phim, phim.tieu_de, lichchieu.ngay_chieu, khung_gio_chieu.thoi_gian_chieu,
                   lichchieu.id AS id_lichchieu, khung_gio_chieu.id AS id_gio
            FROM phim
            INNER JOIN lichchieu ON phim.id = lichchieu.id_phim
            INNER JOIN khung_gio_chieu ON lichchieu.id = khung_gio_chieu.id_lich_chieu
            WHERE phim.id = ? AND lichchieu.id = ? AND khung_gio_chieu.id = ?
        ', [$movieId, $scheduleId, $slotId]);
    }

    /**
     * Ghế không được chọn: map mã ghế (VD A01) => 'paid' | 'held'.
     * paid: đã thanh toán / đã dùng (1, 2). held: chờ thanh toán — đang giữ bởi người khác (0).
     *
     * @return array<string, 'paid'|'held'>
     */
    public function seatHoldStatusByCode(int $slotId, int $scheduleId, int $movieId): array
    {
        $rows = DB::select('
            SELECT ve.ghe, ve.trang_thai FROM ve
            JOIN khung_gio_chieu ON ve.id_thoi_gian_chieu = khung_gio_chieu.id
            JOIN lichchieu ON lichchieu.id = khung_gio_chieu.id_lich_chieu
            WHERE ve.trang_thai IN (0, 1, 2)
              AND ve.id_thoi_gian_chieu = ?
              AND lichchieu.id = ?
              AND lichchieu.id_phim = ?
        ', [$slotId, $scheduleId, $movieId]);

        $map = [];
        foreach ($rows as $row) {
            $st = (int) ($row->trang_thai ?? -1);
            $type = in_array($st, [1, 2], true) ? 'paid' : 'held';
            foreach (explode(',', (string) ($row->ghe ?? '')) as $seat) {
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

    public function findCustomer(string $username, string $password): ?object
    {
        return DB::selectOne(
            'SELECT * FROM taikhoan WHERE user = ? AND pass = ?',
            [$username, $password]
        );
    }

    public function findCustomerByEmail(string $email): ?object
    {
        return DB::selectOne('SELECT * FROM taikhoan WHERE email = ?', [$email]);
    }

    public function insertCustomer(string $email, string $username, string $password, string $name, string $phone, string $address): void
    {
        DB::insert(
            'INSERT INTO taikhoan (email, user, pass, dia_chi, phone, name, vai_tro, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$email, $username, $password, $address, $phone, $name, 0, '']
        );
    }

    public function updateCustomer(int $id, string $username, string $email, string $phone, string $address): void
    {
        DB::update(
            'UPDATE taikhoan SET user = ?, email = ?, phone = ?, dia_chi = ? WHERE id = ?',
            [$username, $email, $phone, $address, $id]
        );
    }

    public function customer(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM taikhoan WHERE id = ?', [$id]);
    }

    public function currentPassword(int $id): ?string
    {
        $row = DB::selectOne('SELECT pass FROM taikhoan WHERE id = ?', [$id]);

        return $row?->pass;
    }

    public function updatePassword(int $id, string $password): void
    {
        DB::update('UPDATE taikhoan SET pass = ? WHERE id = ?', [$password, $id]);
    }

    public function ticketsForCustomer(int $userId): array
    {
        return DB::select('
            SELECT v.id, phim.tieu_de, lichchieu.ngay_chieu, khung_gio_chieu.thoi_gian_chieu, taikhoan.name,
                   v.ghe, v.price, v.ngay_dat, v.combo, v.trang_thai, phongchieu.name AS tenphong
            FROM ve v
            LEFT JOIN khung_gio_chieu ON khung_gio_chieu.id = v.id_thoi_gian_chieu
            LEFT JOIN taikhoan ON taikhoan.id = v.id_tk
            LEFT JOIN phim ON phim.id = v.id_phim
            LEFT JOIN lichchieu ON lichchieu.id = v.id_ngay_chieu
            LEFT JOIN phongchieu ON phongchieu.id = khung_gio_chieu.id_phong
            WHERE v.trang_thai IN (1, 2, 3, 4) AND v.id_tk = ?
            ORDER BY v.id DESC
        ', [$userId]);
    }

    public function ticketDetail(int $ticketId): ?object
    {
        $deadlineCol = Schema::hasColumn('ve', 'cho_thanh_toan_den') ? ', v.cho_thanh_toan_den' : '';

        return DB::selectOne("
            SELECT v.id, v.id_tk, phim.tieu_de, lichchieu.ngay_chieu, v.price, v.ngay_dat, v.ghe, v.combo, taikhoan.name,
                   khung_gio_chieu.thoi_gian_chieu, v.id_hd, v.trang_thai, phongchieu.name AS tenphong
                   {$deadlineCol}
            FROM ve v
            LEFT JOIN taikhoan ON taikhoan.id = v.id_tk
            LEFT JOIN khung_gio_chieu ON khung_gio_chieu.id = v.id_thoi_gian_chieu
            LEFT JOIN phim ON phim.id = v.id_phim
            LEFT JOIN lichchieu ON lichchieu.id = khung_gio_chieu.id_lich_chieu
            LEFT JOIN phongchieu ON phongchieu.id = khung_gio_chieu.id_phong
            WHERE v.id = ?
        ", [$ticketId]);
    }

    public function paymentDeadlineForTicket(object $ticket): Carbon
    {
        $minutes = (int) config('cinepass.booking_payment_timeout_minutes', 4);
        if (Schema::hasColumn('ve', 'cho_thanh_toan_den') && ! empty($ticket->cho_thanh_toan_den ?? null)) {
            return Carbon::parse($ticket->cho_thanh_toan_den);
        }

        return Carbon::parse($ticket->ngay_dat)->addMinutes($minutes);
    }

    /** Hủy vé chờ (0) nếu đã quá hạn thanh toán; xóa hóa đơn tương ứng. Trả true nếu đã hủy. */
    public function cancelPendingTicketIfExpired(int $veId, int $userId): bool
    {
        $extra = Schema::hasColumn('ve', 'cho_thanh_toan_den') ? ', cho_thanh_toan_den' : '';
        $row = DB::selectOne("SELECT id, id_tk, trang_thai, id_hd, ngay_dat{$extra} FROM ve WHERE id = ?", [$veId]);
        if ($row === null || (int) $row->id_tk !== $userId || (int) $row->trang_thai !== 0) {
            return false;
        }

        $minutes = (int) config('cinepass.booking_payment_timeout_minutes', 4);
        if (Schema::hasColumn('ve', 'cho_thanh_toan_den') && ! empty($row->cho_thanh_toan_den ?? null)) {
            $deadline = Carbon::parse($row->cho_thanh_toan_den);
        } else {
            $deadline = Carbon::parse($row->ngay_dat)->addMinutes($minutes);
        }

        if (now()->lte($deadline)) {
            return false;
        }

        DB::update('UPDATE ve SET trang_thai = 3 WHERE id = ?', [$veId]);
        $idHd = (int) ($row->id_hd ?? 0);
        if ($idHd > 0) {
            DB::delete('DELETE FROM hoa_don WHERE id = ?', [$idHd]);
        }

        return true;
    }

    public function cancelTicket(int $ticketId): void
    {
        DB::update('UPDATE ve SET trang_thai = 3 WHERE ve.id = ?', [$ticketId]);
    }

    public function createInvoice(string $paidAt, float|int|string $amount): int
    {
        return (int) DB::table('hoa_don')->insertGetId([
            'ngay_tt' => $paidAt,
            'thanh_tien' => $amount,
        ]);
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

    /** Bản đồ ma_tier → gia VND (ưu tiên loai_ghe trong DB, fallback chính giá trị cấu hình). */
    public function seatTierPriceMap(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        if (Schema::hasTable('loai_ghe')) {
            $rows = DB::select('SELECT ma_tier, gia FROM loai_ghe');
            $cache = [];
            foreach ($rows as $r) {
                $cache[(int) $r->ma_tier] = (int) $r->gia;
            }

            return $cache;
        }
        $cache = [];

        return $cache;
    }

    private function resolveTierPrice(int $configValue): int
    {
        $map = $this->seatTierPriceMap();

        return $map[$configValue] ?? $configValue;
    }

    /** Trả về seat_rows với giá thực (đã ánh xạ từ DB). Dùng cho view chọn ghế. */
    public function seatRowsWithPrices(): array
    {
        $rows = config('cinepass.seat_rows', []);
        $map = $this->seatTierPriceMap();
        $out = [];
        foreach ($rows as $letter => $list) {
            $out[$letter] = array_map(function ($pair) use ($map) {
                if (is_array($pair) && count($pair) >= 2) {
                    $price = isset($map[(int) $pair[1]]) ? $map[(int) $pair[1]] : (int) $pair[1];

                    return [$pair[0], $price];
                }

                return $pair;
            }, $list);
        }

        return $out;
    }

    /** @return list<object> Combos hiển thị ở trang đặt vé; đọc từ DB nếu có, fallback config. */
    public function activeCombos(): array
    {
        if (Schema::hasTable('combo')) {
            return DB::select('SELECT id, slug, ten, mo_ta, gia, thu_tu FROM combo ORDER BY thu_tu ASC, id ASC');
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
            'price' => $price,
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

        return (int) DB::table('ve')->insertGetId($payload);
    }

    /** Xác nhận thanh toán: chỉ vé chờ (0) của đúng khách. */
    public function markTicketPaidAfterTransfer(int $veId, int $userId): bool
    {
        $row = DB::selectOne('SELECT id, id_tk, trang_thai, id_hd FROM ve WHERE id = ?', [$veId]);
        if ($row === null || (int) $row->id_tk !== $userId || (int) $row->trang_thai !== 0) {
            return false;
        }

        $now = now()->format('Y-m-d H:i:s');
        if (Schema::hasColumn('ve', 'cho_thanh_toan_den')) {
            DB::update('UPDATE ve SET trang_thai = 1, ngay_dat = ?, cho_thanh_toan_den = NULL WHERE id = ?', [$now, $veId]);
        } else {
            DB::update('UPDATE ve SET trang_thai = 1, ngay_dat = ? WHERE id = ?', [$now, $veId]);
        }
        $idHd = (int) ($row->id_hd ?? 0);
        if ($idHd > 0) {
            DB::update('UPDATE hoa_don SET ngay_tt = ? WHERE id = ?', [$now, $idHd]);
        }

        return true;
    }
}
