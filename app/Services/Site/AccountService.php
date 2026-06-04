<?php

namespace App\Services\Site;

use App\Models\TaiKhoan;
use App\Services\Concerns\VerifiesTaiKhoanPassword;
use Illuminate\Support\Facades\Hash;

class AccountService
{
    use VerifiesTaiKhoanPassword;

    public function findByCredentials(string $username, string $password): ?TaiKhoan
    {
        $account = TaiKhoan::query()->where('user', $username)->first();
        if ($account === null || ! $this->verifyTaiKhoanPassword($account, $password)) {
            return null;
        }

        return $account;
    }

    public function findByEmail(string $email): ?TaiKhoan
    {
        return TaiKhoan::query()->where('email', $email)->first();
    }

    public function register(
        string $email,
        string $username,
        string $password,
        string $name,
        string $phone,
        string $address
    ): TaiKhoan {
        return TaiKhoan::query()->create([
            'email' => $email,
            'user' => $username,
            'pass' => Hash::make($password),
            'dia_chi' => $address,
            'phone' => $phone,
            'name' => $name,
            'vai_tro' => TaiKhoan::VAI_TRO_KHACH,
            'img' => '',
        ]);
    }

    public function updateProfile(int $id, string $username, string $email, string $phone, string $address): void
    {
        TaiKhoan::query()->whereKey($id)->update([
            'user' => $username,
            'email' => $email,
            'phone' => $phone,
            'dia_chi' => $address,
        ]);
    }

    public function find(int $id): ?TaiKhoan
    {
        return TaiKhoan::query()->find($id);
    }

    public function currentPassword(int $id): ?string
    {
        return TaiKhoan::query()->whereKey($id)->value('pass');
    }

    public function updatePassword(int $id, string $password): void
    {
        TaiKhoan::query()->whereKey($id)->update([
            'pass' => Hash::make($password),
        ]);
    }
}
