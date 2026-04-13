@extends('layouts.admin')

@section('title', 'Tài khoản quản trị')

@section('content')
    <h1>Phân quyền — tài khoản quản trị</h1>
    <p><a href="{{ route('admin.staff.create') }}" class="btn btn-primary">Thêm tài khoản</a></p>
    <p style="color:#94a3b8;font-size:14px;max-width:720px;">Vai trò <strong>1 — Quản trị viên</strong>: toàn quyền, quản lý cả tài khoản nhân viên. Vai trò <strong>2 — Nhân viên</strong>: đăng nhập admin nhưng không vào mục này.</p>
    <div class="card" style="max-width:960px;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Đăng nhập</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th style="width:180px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($staff as $s)
                    <tr>
                        <td>{{ $s->id }}</td>
                        <td>{{ $s->name }}</td>
                        <td>{{ $s->user }}</td>
                        <td>{{ $s->email }}</td>
                        <td>{{ (int)$s->vai_tro === 1 ? 'Quản trị viên' : 'Nhân viên' }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.staff.edit', $s->id) }}">Sửa</a>
                            <form action="{{ route('admin.staff.destroy', $s->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa tài khoản này?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
