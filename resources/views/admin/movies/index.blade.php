@extends('layouts.admin')

@section('title', 'Phim')

@section('content')
    <h1>Quản lý phim</h1>
    <p>
        <a href="{{ route('admin.movies.create') }}" class="btn btn-primary">Thêm phim</a>
    </p>

    <div class="card" style="margin-bottom:20px;">
        <form method="get" action="{{ route('admin.movies.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div>
                <label for="ten">Tên phim</label>
                <input id="ten" type="text" name="ten" value="{{ $filters['ten'] ?? '' }}" placeholder="Tìm theo tên">
            </div>
            <div>
                <label for="loai">Tên thể loại</label>
                <select id="loai" name="loai">
                    <option value="">— Chọn —</option>
                    @foreach($genres as $g)
                        <option value="{{ $g->name }}" @selected(($filters['loai'] ?? '') === $g->name)>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-secondary">Lọc</button>
            </div>
        </form>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Poster</th>
                    <th>Tên phim</th>
                    <th>Loại</th>
                    <th>Ngày PH</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($movies as $m)
                    <tr>
                        <td>{{ $m->id }}</td>
                        <td>
                            @if(!empty($m->img))
                                <img src="{{ asset('site/imgavt/'.$m->img) }}" alt="" width="48" height="64" style="object-fit:cover;border-radius:4px;">
                            @endif
                        </td>
                        <td>{{ $m->tieu_de }}</td>
                        <td>{{ $m->ten_loai }}</td>
                        <td>{{ $m->date_phat_hanh }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.movies.edit', $m->id) }}">Sửa</a>
                            <form action="{{ route('admin.movies.destroy', $m->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa phim này?');">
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
