@extends('layouts.admin')

@section('title', 'Rạp chiếu')

@section('content')
    <h1>Rạp chiếu</h1>
    <p><a href="{{ route('admin.raps.create') }}" class="btn btn-primary">Thêm rạp</a></p>
    <div class="card" style="max-width:900px;">
        @if(count($raps) === 0)
            <p style="color:#94a3b8;">Chưa có dữ liệu rạp. Chạy <code style="color:#facc15;">php artisan migrate</code> rồi thêm rạp.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên rạp</th>
                        <th>Địa chỉ</th>
                        <th style="width:180px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($raps as $r)
                        <tr>
                            <td>{{ $r->id }}</td>
                            <td>{{ $r->name }}</td>
                            <td>{{ $r->dia_chi ?? '—' }}</td>
                            <td class="row-actions">
                                <a class="btn btn-outline" href="{{ route('admin.raps.edit', $r->id) }}">Sửa</a>
                                <form action="{{ route('admin.raps.destroy', $r->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa rạp này?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
