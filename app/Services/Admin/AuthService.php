<?php

namespace App\Services\Admin;

use App\Models\TaiKhoan;
use App\Services\Concerns\VerifiesTaiKhoanPassword;

class AuthService
{
    use VerifiesTaiKhoanPassword;

    public function findStaff(string $username, string $password): ?TaiKhoan
    {
        $account = TaiKhoan::query()->where('user', $username)->first();
        if ($account === null || ! $this->verifyTaiKhoanPassword($account, $password)) {
            return null;
        }

        $role = (int) $account->vai_tro;
        if (! in_array($role, [TaiKhoan::VAI_TRO_NHAN_VIEN, TaiKhoan::VAI_TRO_ADMIN], true)) {
            return null;
        }

        return $account;
    }
}
