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
                    @if(isset($schedules[0]) && property_exists($schedules[0], 'ten_rap'))
                        <th>Rạp</th>
                    @endif
                    <th>Ngày chiếu</th>
                    <th style="width:180px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($schedules as $l)
                    @php($isPast = substr((string) $l->ngay_chieu, 0, 10) < $today)
                    <tr @class(['cp-row-past' => $isPast])>
                        <td>{{ $l->id }}</td>
                        <td>{{ $l->tieu_de }}</td>
                        @if(property_exists($l, 'ten_rap'))
                            <td>{{ $l->ten_rap ?? '—' }}</td>
                        @endif
                        <td>
                            {{ $l->ngay_chieu }}
                            @if($isPast)
                                <span style="margin-left:8px;padding:2px 8px;border-radius:999px;background:#7f1d1d;color:#fecaca;font-size:11px;">Đã qua — ẩn khỏi site</span>
                            @endif
                        </td>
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
