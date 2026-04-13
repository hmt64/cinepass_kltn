@extends('layouts.admin')

@section('title', 'Lịch chiếu')

@section('content')
    <h1>Lịch chiếu (theo ngày)</h1>
    <p><a href="{{ route('admin.schedules.create') }}" class="btn btn-primary">Thêm lịch chiếu</a></p>
    <div class="card" style="max-width:960px;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Phim</th>
                    <th>Ngày chiếu</th>
                    <th style="width:180px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($schedules as $l)
                    <tr>
                        <td>{{ $l->id }}</td>
                        <td>{{ $l->tieu_de }}</td>
                        <td>{{ $l->ngay_chieu }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.schedules.edit', $l->id) }}">Sửa</a>
                            <form action="{{ route('admin.schedules.destroy', $l->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa lịch này?');">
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
