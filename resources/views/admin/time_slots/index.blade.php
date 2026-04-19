@extends('layouts.admin')

@section('title', 'Khung giờ chiếu')

@section('content')
    <h1>Khung giờ chiếu</h1>
    <p><a href="{{ route('admin.time-slots.create') }}" class="btn btn-primary">Thêm suất chiếu</a></p>
    <div class="card" style="max-width:1100px;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Phim</th>
                    @if(isset($slots[0]) && property_exists($slots[0], 'ten_rap'))
                        <th>Rạp</th>
                    @endif
                    <th>Ngày</th>
                    <th>Giờ chiếu</th>
                    <th>Phòng</th>
                    <th style="width:180px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($slots as $g)
                    <tr>
                        <td>{{ $g->id }}</td>
                        <td>{{ $g->tieu_de }}</td>
                        @if(property_exists($g, 'ten_rap'))
                            <td>{{ $g->ten_rap ?? '—' }}</td>
                        @endif
                        <td>{{ $g->ngay_chieu }}</td>
                        <td>{{ $g->thoi_gian_chieu }}</td>
                        <td>{{ $g->ten_phong }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.time-slots.edit', $g->id) }}">Sửa</a>
                            <form action="{{ route('admin.time-slots.destroy', $g->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa suất này?');">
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
