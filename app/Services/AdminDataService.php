<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDataService
{
    public function findStaff(string $username, string $password): ?object
    {
        $row = DB::selectOne(
            'SELECT * FROM taikhoan WHERE user = ? AND pass = ?',
            [$username, $password]
        );
        if ($row === null) {
            return null;
        }
        $role = (int) ($row->vai_tro ?? -1);
        if (! in_array($role, [1, 2], true)) {
            return null;
        }

        return $row;
    }

    /** @return array<string, int> */
    public function dashboardCounts(): array
    {
        $movies = (int) DB::selectOne('SELECT COUNT(*) AS c FROM phim')->c;
        $genres = (int) DB::selectOne('SELECT COUNT(*) AS c FROM loaiphim')->c;
        $customers = (int) DB::selectOne('SELECT COUNT(*) AS c FROM taikhoan WHERE vai_tro = 0')->c;
        $tickets = (int) DB::selectOne('SELECT COUNT(*) AS c FROM ve WHERE trang_thai IN (1,2,4)')->c;
        $raps = Schema::hasTable('rapchieu')
            ? (int) DB::selectOne('SELECT COUNT(*) AS c FROM rapchieu')->c
            : 0;
        $rooms = (int) DB::selectOne('SELECT COUNT(*) AS c FROM phongchieu')->c;

        return [
            'movies' => $movies,
            'genres' => $genres,
            'customers' => $customers,
            'tickets' => $tickets,
            'raps' => $raps,
            'rooms' => $rooms,
        ];
    }

    public function allGenres(): array
    {
        return DB::select('SELECT * FROM loaiphim ORDER BY id ASC');
    }

    public function genre(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM loaiphim WHERE id = ?', [$id]);
    }

    public function insertGenre(string $name): void
    {
        DB::insert('INSERT INTO loaiphim (`name`) VALUES (?)', [$name]);
    }

    public function updateGenre(int $id, string $name): void
    {
        DB::update('UPDATE loaiphim SET `name` = ? WHERE id = ?', [$name, $id]);
    }

    public function deleteGenre(int $id): void
    {
        DB::delete('DELETE FROM loaiphim WHERE id = ?', [$id]);
    }

    public function countMoviesInGenre(int $genreId): int
    {
        return (int) DB::selectOne('SELECT COUNT(*) AS c FROM phim WHERE id_loai = ?', [$genreId])->c;
    }

    /**
     * @return list<object>
     */
    public function adminMovieList(?string $title, ?string $genreName): array
    {
        $sql = '
            SELECT p.id, p.tieu_de, p.daodien, p.dienvien, p.img, p.date_phat_hanh, p.thoi_luong_phim, loaiphim.name AS ten_loai
            FROM phim p
            INNER JOIN loaiphim ON loaiphim.id = p.id_loai
            WHERE 1 = 1
        ';
        $bindings = [];
        if ($title !== null && $title !== '') {
            $sql .= ' AND p.tieu_de LIKE ?';
            $bindings[] = '%'.$title.'%';
        }
        if ($genreName !== null && $genreName !== '') {
            $sql .= ' AND loaiphim.name LIKE ?';
            $bindings[] = '%'.$genreName.'%';
        }
        $sql .= ' ORDER BY p.id DESC';

        return DB::select($sql, $bindings);
    }

    public function movieRow(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM phim WHERE id = ?', [$id]);
    }

    public function insertMovie(
        string $tieuDe,
        string $daoDien,
        string $dienVien,
        string $img,
        string $moTa,
        int|string $thoiLuong,
        string $quocGia,
        string $giaHanTuoi,
        string $datePhatHanh,
        int $idLoai,
        string $linkTrailer
    ): void {
        DB::insert(
            'INSERT INTO phim (tieu_de, daodien, dienvien, img, mo_ta, thoi_luong_phim, quoc_gia, gia_han_tuoi, date_phat_hanh, id_loai, link_trailer)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $tieuDe, $daoDien, $dienVien, $img, $moTa, $thoiLuong, $quocGia, $giaHanTuoi, $datePhatHanh, $idLoai, $linkTrailer,
            ]
        );
    }

    public function updateMovie(
        int $id,
        string $tieuDe,
        string $daoDien,
        string $dienVien,
        ?string $img,
        string $moTa,
        int|string $thoiLuong,
        string $quocGia,
        string $giaHanTuoi,
        string $datePhatHanh,
        int $idLoai,
        string $linkTrailer
    ): void {
        if ($img !== null && $img !== '') {
            DB::update(
                'UPDATE phim SET tieu_de = ?, daodien = ?, dienvien = ?, img = ?, mo_ta = ?, thoi_luong_phim = ?, quoc_gia = ?, gia_han_tuoi = ?, date_phat_hanh = ?, id_loai = ?, link_trailer = ? WHERE id = ?',
                [$tieuDe, $daoDien, $dienVien, $img, $moTa, $thoiLuong, $quocGia, $giaHanTuoi, $datePhatHanh, $idLoai, $linkTrailer, $id]
            );
        } else {
            DB::update(
                'UPDATE phim SET tieu_de = ?, daodien = ?, dienvien = ?, mo_ta = ?, thoi_luong_phim = ?, quoc_gia = ?, gia_han_tuoi = ?, date_phat_hanh = ?, id_loai = ?, link_trailer = ? WHERE id = ?',
                [$tieuDe, $daoDien, $dienVien, $moTa, $thoiLuong, $quocGia, $giaHanTuoi, $datePhatHanh, $idLoai, $linkTrailer, $id]
            );
        }
    }

    public function deleteMovie(int $id): void
    {
        DB::delete('DELETE FROM phim WHERE id = ?', [$id]);
    }

    /**
     * @return list<object>
     */
    public function customers(): array
    {
        return DB::select('
            SELECT t.id, t.name, t.user, t.email, t.phone, t.dia_chi
            FROM taikhoan t
            WHERE t.vai_tro = 0
            ORDER BY t.id DESC
            LIMIT 200
        ');
    }

    public function newsTableExists(): bool
    {
        return Schema::hasTable('tin_tuc');
    }

    /** @return list<object> */
    public function adminNewsList(): array
    {
        if (! $this->newsTableExists()) {
            return [];
        }

        return DB::select('
            SELECT id, tieu_de, img, trich_dan, created_at, updated_at
            FROM tin_tuc
            ORDER BY created_at DESC, id DESC
        ');
    }

    public function adminNewsRow(int $id): ?object
    {
        if (! $this->newsTableExists()) {
            return null;
        }

        return DB::selectOne('SELECT * FROM tin_tuc WHERE id = ?', [$id]);
    }

    public function insertNews(string $tieuDe, string $imgFileName, ?string $trichDan, string $noiDung): void
    {
        DB::table('tin_tuc')->insert([
            'tieu_de' => $tieuDe,
            'img' => $imgFileName !== '' ? $imgFileName : null,
            'trich_dan' => ($trichDan !== null && $trichDan !== '') ? $trichDan : null,
            'noi_dung' => $noiDung,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function updateNews(int $id, string $tieuDe, ?string $trichDan, string $noiDung, ?string $imgFileName = null): void
    {
        $payload = [
            'tieu_de' => $tieuDe,
            'trich_dan' => ($trichDan !== null && $trichDan !== '') ? $trichDan : null,
            'noi_dung' => $noiDung,
            'updated_at' => now(),
        ];
        if ($imgFileName !== null && $imgFileName !== '') {
            $payload['img'] = $imgFileName;
        }
        DB::table('tin_tuc')->where('id', $id)->update($payload);
    }

    public function deleteNews(int $id): void
    {
        $row = DB::selectOne('SELECT img FROM tin_tuc WHERE id = ?', [$id]);
        if ($row !== null && ! empty($row->img)) {
            $path = public_path('site/imgnews/'.$row->img);
            if (is_file($path)) {
                @unlink($path);
            }
        }
        DB::delete('DELETE FROM tin_tuc WHERE id = ?', [$id]);
    }

    // --- Rạp chiếu ---

    /** @return list<object> */
    public function allRaps(): array
    {
        if (! Schema::hasTable('rapchieu')) {
            return [];
        }

        return DB::select('SELECT * FROM rapchieu ORDER BY id ASC');
    }

    public function rap(int $id): ?object
    {
        if (! Schema::hasTable('rapchieu')) {
            return null;
        }

        return DB::selectOne('SELECT * FROM rapchieu WHERE id = ?', [$id]);
    }

    public function insertRap(string $name, ?string $diaChi): void
    {
        DB::table('rapchieu')->insert([
            'name' => $name,
            'dia_chi' => ($diaChi !== null && $diaChi !== '') ? $diaChi : null,
        ]);
    }

    public function updateRap(int $id, string $name, ?string $diaChi): void
    {
        DB::table('rapchieu')->where('id', $id)->update([
            'name' => $name,
            'dia_chi' => ($diaChi !== null && $diaChi !== '') ? $diaChi : null,
        ]);
    }

    public function deleteRap(int $id): void
    {
        DB::delete('DELETE FROM rapchieu WHERE id = ?', [$id]);
    }

    public function countRoomsInRap(int $rapId): int
    {
        if (! Schema::hasColumn('phongchieu', 'id_rap')) {
            return 0;
        }

        return (int) DB::table('phongchieu')->where('id_rap', $rapId)->count();
    }

    // --- Phòng chiếu ---

    /** @return list<object> */
    public function allRooms(): array
    {
        if (Schema::hasColumn('phongchieu', 'id_rap') && Schema::hasTable('rapchieu')) {
            return DB::select('
                SELECT p.*, r.name AS ten_rap
                FROM phongchieu p
                LEFT JOIN rapchieu r ON r.id = p.id_rap
                ORDER BY p.id ASC
            ');
        }

        return DB::select('SELECT * FROM phongchieu ORDER BY id ASC');
    }

    public function room(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM phongchieu WHERE id = ?', [$id]);
    }

    public function insertRoom(string $name, ?int $idRap): void
    {
        $payload = ['name' => $name];
        if (Schema::hasColumn('phongchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }
        DB::table('phongchieu')->insert($payload);
    }

    public function updateRoom(int $id, string $name, ?int $idRap): void
    {
        $payload = ['name' => $name];
        if (Schema::hasColumn('phongchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }
        DB::table('phongchieu')->where('id', $id)->update($payload);
    }

    public function deleteRoom(int $id): void
    {
        DB::delete('DELETE FROM phongchieu WHERE id = ?', [$id]);
    }

    public function countSlotsUsingRoom(int $roomId): int
    {
        return (int) DB::table('khung_gio_chieu')->where('id_phong', $roomId)->count();
    }

    // --- Lịch chiếu (ngày + phim) ---

    /** @return list<object> */
    public function allSchedules(): array
    {
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')) {
            return DB::select('
                SELECT l.*, phim.tieu_de, r.name AS ten_rap
                FROM lichchieu l
                INNER JOIN phim ON phim.id = l.id_phim
                LEFT JOIN rapchieu r ON r.id = l.id_rap
                ORDER BY l.ngay_chieu DESC, l.id DESC
            ');
        }

        return DB::select('
            SELECT l.*, phim.tieu_de
            FROM lichchieu l
            INNER JOIN phim ON phim.id = l.id_phim
            ORDER BY l.ngay_chieu DESC, l.id DESC
        ');
    }

    public function schedule(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM lichchieu WHERE id = ?', [$id]);
    }

    public function insertSchedule(int $movieId, string $ngayChieu, ?int $idRap = null): void
    {
        $payload = [
            'id_phim' => $movieId,
            'ngay_chieu' => $ngayChieu,
        ];
        if (Schema::hasColumn('lichchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }
        DB::table('lichchieu')->insert($payload);
    }

    public function updateSchedule(int $id, int $movieId, string $ngayChieu, ?int $idRap = null): void
    {
        if ($this->countSlotsInSchedule($id) > 0 && Schema::hasColumn('lichchieu', 'id_rap')) {
            $row = $this->schedule($id);
            $idRap = $row !== null && $row->id_rap !== null ? (int) $row->id_rap : null;
        }
        $payload = [
            'id_phim' => $movieId,
            'ngay_chieu' => $ngayChieu,
        ];
        if (Schema::hasColumn('lichchieu', 'id_rap')) {
            $payload['id_rap'] = $idRap;
        }
        DB::table('lichchieu')->where('id', $id)->update($payload);
    }

    /** Phòng thuộc đúng rạp của lịch (để chọn suất). @return list<object> */
    public function roomsForSchedule(int $scheduleId): array
    {
        $sch = $this->schedule($scheduleId);
        if ($sch === null) {
            return [];
        }
        if (Schema::hasColumn('lichchieu', 'id_rap') && Schema::hasColumn('phongchieu', 'id_rap')) {
            $rid = (int) ($sch->id_rap ?? 0);
            if ($rid > 0) {
                return DB::select('SELECT * FROM phongchieu WHERE id_rap = ? ORDER BY id ASC', [$rid]);
            }
        }

        return $this->allRooms();
    }

    public function roomBelongsToScheduleRap(int $roomId, int $scheduleId): bool
    {
        if (! Schema::hasColumn('lichchieu', 'id_rap') || ! Schema::hasColumn('phongchieu', 'id_rap')) {
            return true;
        }
        $sch = $this->schedule($scheduleId);
        $room = $this->room($roomId);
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

    public function deleteSchedule(int $id): void
    {
        DB::delete('DELETE FROM lichchieu WHERE id = ?', [$id]);
    }

    public function countSlotsInSchedule(int $scheduleId): int
    {
        return (int) DB::table('khung_gio_chieu')->where('id_lich_chieu', $scheduleId)->count();
    }

    // --- Khung giờ chiếu ---

    /** @return list<object> */
    public function allTimeSlots(): array
    {
        if (Schema::hasTable('rapchieu') && Schema::hasColumn('lichchieu', 'id_rap')) {
            return DB::select('
                SELECT g.*, l.ngay_chieu, l.id_rap, phim.tieu_de, p.name AS ten_phong, r.name AS ten_rap
                FROM khung_gio_chieu g
                INNER JOIN lichchieu l ON l.id = g.id_lich_chieu
                INNER JOIN phim ON phim.id = l.id_phim
                INNER JOIN phongchieu p ON p.id = g.id_phong
                LEFT JOIN rapchieu r ON r.id = l.id_rap
                ORDER BY l.ngay_chieu ASC, g.thoi_gian_chieu ASC, g.id ASC
            ');
        }

        return DB::select('
            SELECT g.*, l.ngay_chieu, phim.tieu_de, p.name AS ten_phong
            FROM khung_gio_chieu g
            INNER JOIN lichchieu l ON l.id = g.id_lich_chieu
            INNER JOIN phim ON phim.id = l.id_phim
            INNER JOIN phongchieu p ON p.id = g.id_phong
            ORDER BY l.ngay_chieu ASC, g.thoi_gian_chieu ASC, g.id ASC
        ');
    }

    public function timeSlot(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM khung_gio_chieu WHERE id = ?', [$id]);
    }

    public function insertTimeSlot(int $scheduleId, string $thoiGian, int $roomId): void
    {
        DB::table('khung_gio_chieu')->insert([
            'id_lich_chieu' => $scheduleId,
            'thoi_gian_chieu' => $thoiGian,
            'id_phong' => $roomId,
        ]);
    }

    public function updateTimeSlot(int $id, int $scheduleId, string $thoiGian, int $roomId): void
    {
        DB::table('khung_gio_chieu')->where('id', $id)->update([
            'id_lich_chieu' => $scheduleId,
            'thoi_gian_chieu' => $thoiGian,
            'id_phong' => $roomId,
        ]);
    }

    public function deleteTimeSlot(int $id): void
    {
        DB::delete('DELETE FROM khung_gio_chieu WHERE id = ?', [$id]);
    }

    public function countTicketsForTimeSlot(int $slotId): int
    {
        return (int) DB::table('ve')->where('id_thoi_gian_chieu', $slotId)->count();
    }

    // --- Tài khoản quản trị (vai_tro 1, 2) ---

    /** @return list<object> */
    public function adminStaffList(): array
    {
        return DB::select('
            SELECT id, name, user, email, phone, dia_chi, vai_tro, img
            FROM taikhoan
            WHERE vai_tro IN (1, 2)
            ORDER BY vai_tro ASC, id ASC
        ');
    }

    public function adminStaffRow(int $id): ?object
    {
        return DB::selectOne('SELECT * FROM taikhoan WHERE id = ? AND vai_tro IN (1, 2)', [$id]);
    }

    public function taikhoanUserTaken(string $user, ?int $exceptId = null): bool
    {
        $q = DB::table('taikhoan')->where('user', $user);
        if ($exceptId !== null) {
            $q->where('id', '!=', $exceptId);
        }

        return $q->exists();
    }

    public function insertAdminStaff(
        string $name,
        string $user,
        string $pass,
        string $email,
        string $phone,
        string $diaChi,
        int $vaiTro
    ): void {
        DB::table('taikhoan')->insert([
            'name' => $name,
            'user' => $user,
            'pass' => $pass,
            'email' => $email,
            'phone' => $phone,
            'dia_chi' => $diaChi,
            'vai_tro' => $vaiTro,
            'img' => '',
        ]);
    }

    public function updateAdminStaff(
        int $id,
        string $name,
        string $user,
        string $email,
        string $phone,
        string $diaChi,
        int $vaiTro,
        ?string $pass = null
    ): void {
        $payload = [
            'name' => $name,
            'user' => $user,
            'email' => $email,
            'phone' => $phone,
            'dia_chi' => $diaChi,
            'vai_tro' => $vaiTro,
        ];
        if ($pass !== null && $pass !== '') {
            $payload['pass'] = $pass;
        }
        DB::table('taikhoan')->where('id', $id)->update($payload);
    }

    public function deleteAdminStaff(int $id): void
    {
        DB::delete('DELETE FROM taikhoan WHERE id = ? AND vai_tro IN (1, 2)', [$id]);
    }

    // --- Giá ghế theo loại ---

    /** @return list<object> */
    public function seatTiers(): array
    {
        if (! Schema::hasTable('loai_ghe')) {
            return [];
        }

        return DB::select('SELECT id, ten, gia, ma_tier FROM loai_ghe ORDER BY ma_tier ASC');
    }

    public function seatTier(int $id): ?object
    {
        if (! Schema::hasTable('loai_ghe')) {
            return null;
        }

        return DB::selectOne('SELECT id, ten, gia, ma_tier FROM loai_ghe WHERE id = ?', [$id]);
    }

    public function updateSeatTier(int $id, string $ten, int $gia): void
    {
        DB::table('loai_ghe')->where('id', $id)->update([
            'ten' => $ten,
            'gia' => max(0, $gia),
        ]);
    }

    // --- Combo ---

    /** @return list<object> */
    public function combos(): array
    {
        if (! Schema::hasTable('combo')) {
            return [];
        }

        return DB::select('SELECT id, slug, ten, mo_ta, gia, thu_tu, created_at, updated_at FROM combo ORDER BY thu_tu ASC, id ASC');
    }

    public function combo(int $id): ?object
    {
        if (! Schema::hasTable('combo')) {
            return null;
        }

        return DB::selectOne('SELECT * FROM combo WHERE id = ?', [$id]);
    }

    public function comboSlugTaken(string $slug, ?int $exceptId = null): bool
    {
        $q = DB::table('combo')->where('slug', $slug);
        if ($exceptId !== null) {
            $q->where('id', '!=', $exceptId);
        }

        return $q->exists();
    }

    public function insertCombo(string $slug, string $ten, ?string $moTa, int $gia, int $thuTu): void
    {
        DB::table('combo')->insert([
            'slug' => $slug,
            'ten' => $ten,
            'mo_ta' => ($moTa !== null && $moTa !== '') ? $moTa : null,
            'gia' => max(0, $gia),
            'thu_tu' => max(0, $thuTu),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function updateCombo(int $id, string $slug, string $ten, ?string $moTa, int $gia, int $thuTu): void
    {
        DB::table('combo')->where('id', $id)->update([
            'slug' => $slug,
            'ten' => $ten,
            'mo_ta' => ($moTa !== null && $moTa !== '') ? $moTa : null,
            'gia' => max(0, $gia),
            'thu_tu' => max(0, $thuTu),
            'updated_at' => now(),
        ]);
    }

    public function deleteCombo(int $id): void
    {
        DB::delete('DELETE FROM combo WHERE id = ?', [$id]);
    }
}
