<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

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

        return [
            'movies' => $movies,
            'genres' => $genres,
            'customers' => $customers,
            'tickets' => $tickets,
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
}
