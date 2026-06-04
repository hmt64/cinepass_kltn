<?php

namespace App\Services\Site;

use App\Models\KhungGioChieu;
use App\Models\LichChieu;
use App\Models\LoaiPhim;
use App\Models\Phim;
use App\Models\Ve;
use App\Services\Concerns\HasRapBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class MovieService
{
    use HasRapBranch;

    private const MOVIE_LIST_COLUMNS = [
        'phim.id',
        'phim.tieu_de',
        'phim.daodien',
        'phim.dienvien',
        'phim.img',
        'phim.mo_ta',
        'phim.date_phat_hanh',
        'phim.thoi_luong_phim',
        'loaiphim.name',
        'phim.quoc_gia',
        'phim.gia_han_tuoi',
    ];

    /** @return list<LoaiPhim> */
    public function allGenres(): array
    {
        return LoaiPhim::query()->orderBy('id')->get()->all();
    }

    public function genreName(int $genreId): ?string
    {
        return LoaiPhim::query()->whereKey($genreId)->value('name');
    }

    public function movieHasFutureScheduleAtRap(int $movieId, int $rapId): bool
    {
        if (! $this->lichchieuUsesRapBranch() || $rapId < 1) {
            return true;
        }

        return LichChieu::query()
            ->where('id_phim', $movieId)
            ->where('id_rap', $rapId)
            ->whereDate('ngay_chieu', '>=', now()->toDateString())
            ->exists();
    }

    public function hotMovies(?int $rapId = null): array
    {
        $query = $this->baseMovieQuery($rapId)
            ->leftJoin('ve', function ($join) {
                $join->on('ve.id_phim', '=', 'phim.id')
                    ->whereIn('ve.trang_thai', [1, 2, 4]);
            })
            ->select([...self::MOVIE_LIST_COLUMNS, DB::raw('COUNT(ve.id) AS tong_so_ve')])
            ->groupBy(self::MOVIE_LIST_COLUMNS)
            ->orderByDesc('tong_so_ve')
            ->limit(6);

        return $query->get()->all();
    }

    public function comingSoonMovies(): array
    {
        return $this->baseMovieQuery()
            ->whereDate('phim.date_phat_hanh', '>', now()->toDateString())
            ->orderBy('phim.id')
            ->get()
            ->all();
    }

    public function nowShowingMovies(?int $rapId = null): array
    {
        $query = $this->baseMovieQuery($rapId);

        if ($this->lichchieuUsesRapBranch() && $rapId !== null && $rapId > 0) {
            $query->whereExists(function ($sub) use ($rapId) {
                $sub->selectRaw('1')
                    ->from('lichchieu as lx')
                    ->whereColumn('lx.id_phim', 'phim.id')
                    ->where('lx.id_rap', $rapId)
                    ->whereDate('lx.ngay_chieu', '>=', now()->toDateString());
            });
        } else {
            $query->where(function (Builder $q) {
                $q->whereDate('phim.date_phat_hanh', '<', now()->toDateString())
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('lichchieu as lx')
                            ->whereColumn('lx.id_phim', 'phim.id')
                            ->whereDate('lx.ngay_chieu', '>=', now()->toDateString());
                    });
            });
        }

        return $query->orderByDesc('phim.id')->get()->all();
    }

    public function countAll(?int $rapId = null): int
    {
        if ($this->lichchieuUsesRapBranch() && $rapId !== null && $rapId > 0) {
            return (int) Phim::query()
                ->join('lichchieu as l', 'l.id_phim', '=', 'phim.id')
                ->where('l.id_rap', $rapId)
                ->whereDate('l.ngay_chieu', '>=', now()->toDateString())
                ->distinct('phim.id')
                ->count('phim.id');
        }

        return Phim::query()->count();
    }

    public function paginated(int $page = 1, int $perPage = 8, ?int $rapId = null): array
    {
        $offset = max(0, ($page - 1) * $perPage);

        return $this->baseMovieQuery($rapId)
            ->addSelect('phim.link_trailer')
            ->orderBy('phim.id')
            ->offset($offset)
            ->limit($perPage)
            ->get()
            ->all();
    }

    public function search(string $keyword, int $genreId = 0, ?int $rapId = null): array
    {
        $query = $this->baseMovieQuery($rapId)->addSelect('phim.link_trailer');

        if ($keyword !== '') {
            $query->where('phim.tieu_de', 'like', '%'.$keyword.'%');
        }
        if ($genreId > 0) {
            $query->where('phim.id_loai', $genreId);
        }

        return $query->orderByDesc('phim.id')->get()->all();
    }

    public function find(int $id): ?Phim
    {
        return $this->baseMovieQuery()
            ->addSelect('phim.link_trailer')
            ->where('phim.id', $id)
            ->first();
    }

    public function schedulesForMovie(int $movieId, ?int $rapId = null): array
    {
        $query = LichChieu::query()
            ->leftJoin('phim', 'phim.id', '=', 'lichchieu.id_phim')
            ->select([
                'lichchieu.id',
                'lichchieu.ngay_chieu',
                'phim.tieu_de',
            ])
            ->where('lichchieu.id_phim', $movieId)
            ->orderBy('lichchieu.ngay_chieu');

        if ($this->lichchieuUsesRapBranch() && $rapId !== null && $rapId > 0) {
            $query->where('lichchieu.id_rap', $rapId);
        }

        return $query->get()->all();
    }

    public function timeSlotsForSchedule(int $scheduleId): array
    {
        return KhungGioChieu::query()
            ->join('lichchieu', 'lichchieu.id', '=', 'khung_gio_chieu.id_lich_chieu')
            ->join('phongchieu', 'phongchieu.id', '=', 'khung_gio_chieu.id_phong')
            ->where('lichchieu.id', $scheduleId)
            ->select([
                'khung_gio_chieu.id',
                'khung_gio_chieu.id_lich_chieu',
                'khung_gio_chieu.thoi_gian_chieu',
                'lichchieu.ngay_chieu',
                'khung_gio_chieu.id_phong',
            ])
            ->get()
            ->all();
    }

    private function baseMovieQuery(?int $rapId = null): Builder
    {
        $query = Phim::query()
            ->join('loaiphim', 'loaiphim.id', '=', 'phim.id_loai')
            ->select(self::MOVIE_LIST_COLUMNS);

        if ($this->lichchieuUsesRapBranch() && $rapId !== null && $rapId > 0) {
            $query->whereExists(function ($sub) use ($rapId) {
                $sub->selectRaw('1')
                    ->from('lichchieu as lx')
                    ->whereColumn('lx.id_phim', 'phim.id')
                    ->where('lx.id_rap', $rapId)
                    ->whereDate('lx.ngay_chieu', '>=', now()->toDateString());
            });
        }

        return $query;
    }
}
