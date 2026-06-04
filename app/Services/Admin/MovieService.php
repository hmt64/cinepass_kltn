<?php

namespace App\Services\Admin;

use App\Models\Phim;

class MovieService
{
    /**
     * @return list<object>
     */
    public function list(?string $title, ?string $genreName): array
    {
        $query = Phim::query()
            ->join('loaiphim', 'loaiphim.id', '=', 'phim.id_loai')
            ->select([
                'phim.id',
                'phim.tieu_de',
                'phim.daodien',
                'phim.dienvien',
                'phim.img',
                'phim.date_phat_hanh',
                'phim.thoi_luong_phim',
                'loaiphim.name as ten_loai',
            ]);

        if ($title !== null && $title !== '') {
            $query->where('phim.tieu_de', 'like', '%'.$title.'%');
        }
        if ($genreName !== null && $genreName !== '') {
            $query->where('loaiphim.name', 'like', '%'.$genreName.'%');
        }

        return $query->orderByDesc('phim.id')->get()->all();
    }

    public function find(int $id): ?Phim
    {
        return Phim::query()->find($id);
    }

    public function create(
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
        Phim::query()->create([
            'tieu_de' => $tieuDe,
            'daodien' => $daoDien,
            'dienvien' => $dienVien,
            'img' => $img,
            'mo_ta' => $moTa,
            'thoi_luong_phim' => $thoiLuong,
            'quoc_gia' => $quocGia,
            'gia_han_tuoi' => $giaHanTuoi,
            'date_phat_hanh' => $datePhatHanh,
            'id_loai' => $idLoai,
            'link_trailer' => $linkTrailer,
        ]);
    }

    public function update(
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
        $payload = [
            'tieu_de' => $tieuDe,
            'daodien' => $daoDien,
            'dienvien' => $dienVien,
            'mo_ta' => $moTa,
            'thoi_luong_phim' => $thoiLuong,
            'quoc_gia' => $quocGia,
            'gia_han_tuoi' => $giaHanTuoi,
            'date_phat_hanh' => $datePhatHanh,
            'id_loai' => $idLoai,
            'link_trailer' => $linkTrailer,
        ];

        if ($img !== null && $img !== '') {
            $payload['img'] = $img;
        }

        Phim::query()->whereKey($id)->update($payload);
    }

    public function delete(int $id): void
    {
        Phim::query()->whereKey($id)->delete();
    }
}
