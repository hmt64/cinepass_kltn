@extends('layouts.admin')

@section('title', 'Combo bắp nước')

@section('content')
    <h1>Combo bắp nước</h1>
    <p style="color:#94a3b8;max-width:720px;">Danh mục hiển thị ở bước “Chọn bắp nước” khi khách đặt vé. Sắp xếp theo <strong>Thứ tự</strong> tăng dần.</p>
    <p><a href="{{ route('admin.combos.create') }}" class="btn btn-primary">Thêm combo</a></p>
    <div class="card" style="max-width:1100px;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Thứ tự</th>
                    <th>Tên</th>
                    <th>Slug</th>
                    <th>Mô tả</th>
                    <th>Giá (VND)</th>
                    <th style="width:180px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($combos as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td>{{ $c->thu_tu }}</td>
                        <td>{{ $c->ten }}</td>
                        <td><code style="color:#facc15;">{{ $c->slug }}</code></td>
                        <td>{{ $c->mo_ta ?? '—' }}</td>
                        <td>{{ number_format((int) $c->gia) }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.combos.edit', $c->id) }}">Sửa</a>
                            <form action="{{ route('admin.combos.destroy', $c->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa combo này?');">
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
