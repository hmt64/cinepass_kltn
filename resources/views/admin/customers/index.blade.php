@extends('layouts.admin')

@section('title', 'Khách hàng')

@section('content')
    <h1>Khách hàng (tài khoản vai trò khách)</h1>
    <p style="color:#94a3b8;font-size:14px;">Tối đa 200 bản ghi mới nhất.</p>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Điện thoại</th>
                </tr>
            </thead>
            <tbody>
                @foreach($customers as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td>{{ $c->name }}</td>
                        <td>{{ $c->user }}</td>
                        <td>{{ $c->email }}</td>
                        <td>{{ $c->phone }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
