<?php

namespace App\Services\Concerns;

use App\Models\TaiKhoan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

trait VerifiesTaiKhoanPassword
{
    protected function verifyTaiKhoanPassword(TaiKhoan $account, string $password): bool
    {
        $stored = (string) $account->pass;
        $ok = false;

        try {
            $ok = Hash::check($password, $stored);
        } catch (RuntimeException) {
            $ok = false;
        }

        if (! $ok && hash_equals($stored, $password)) {
            $ok = true;
            $account->pass = Hash::make($password);
            $account->save();
        }

        return $ok;
    }
}
