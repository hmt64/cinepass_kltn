<?php

namespace App\Services\Admin;

use App\Models\TaiKhoan;

class CustomerService
{
    /** @return list<TaiKhoan> */
    public function list(): array
    {
        return TaiKhoan::query()
            ->select(['id', 'name', 'user', 'email', 'phone', 'dia_chi'])
            ->where('vai_tro', TaiKhoan::VAI_TRO_KHACH)
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->all();
    }
}
