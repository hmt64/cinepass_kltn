<?php

namespace App\Services\Admin;

use App\Models\TaiKhoan;
use Illuminate\Support\Facades\Hash;

class StaffService
{
    /** @return list<TaiKhoan> */
    public function list(): array
    {
        return TaiKhoan::query()
            ->whereIn('vai_tro', [TaiKhoan::VAI_TRO_NHAN_VIEN, TaiKhoan::VAI_TRO_ADMIN])
            ->orderBy('vai_tro')
            ->orderBy('id')
            ->get()
            ->all();
    }

    public function find(int $id): ?TaiKhoan
    {
        return TaiKhoan::query()
            ->whereKey($id)
            ->whereIn('vai_tro', [TaiKhoan::VAI_TRO_NHAN_VIEN, TaiKhoan::VAI_TRO_ADMIN])
            ->first();
    }

    public function usernameTaken(string $user, ?int $exceptId = null): bool
    {
        $query = TaiKhoan::query()->where('user', $user);
        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }

    public function create(
        string $name,
        string $user,
        string $pass,
        string $email,
        string $phone,
        string $diaChi,
        int $vaiTro
    ): void {
        TaiKhoan::query()->create([
            'name' => $name,
            'user' => $user,
            'pass' => Hash::make($pass),
            'email' => $email,
            'phone' => $phone,
            'dia_chi' => $diaChi,
            'vai_tro' => $vaiTro,
            'img' => '',
        ]);
    }

    public function update(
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
            $payload['pass'] = Hash::make($pass);
        }

        TaiKhoan::query()
            ->whereKey($id)
            ->whereIn('vai_tro', [TaiKhoan::VAI_TRO_NHAN_VIEN, TaiKhoan::VAI_TRO_ADMIN])
            ->update($payload);
    }

    public function delete(int $id): void
    {
        TaiKhoan::query()
            ->whereKey($id)
            ->whereIn('vai_tro', [TaiKhoan::VAI_TRO_NHAN_VIEN, TaiKhoan::VAI_TRO_ADMIN])
            ->delete();
    }

    public function countStaffRole(): int
    {
        return TaiKhoan::query()->where('vai_tro', TaiKhoan::VAI_TRO_NHAN_VIEN)->count();
    }
}
