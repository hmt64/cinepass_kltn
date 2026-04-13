@extends('layouts.admin')

@section('title', 'Phòng chiếu')

@section('content')
    <h1>Phòng chiếu</h1>
    <p><a href="{{ route('admin.rooms.create') }}" class="btn btn-primary">Thêm phòng</a></p>
    <div class="card" style="max-width:900px;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên phòng</th>
                    <th>Rạp</th>
                    <th style="width:180px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($rooms as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td>{{ $p->name }}</td>
                        <td>{{ $p->ten_rap ?? ($p->id_rap ?? '—') }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.rooms.edit', $p->id) }}">Sửa</a>
                            <form action="{{ route('admin.rooms.destroy', $p->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa phòng này?');">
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
