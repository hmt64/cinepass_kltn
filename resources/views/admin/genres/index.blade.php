@extends('layouts.admin')

@section('title', 'Thể loại phim')

@section('content')
    <h1>Quản lý thể loại</h1>
    <p><a href="{{ route('admin.genres.create') }}" class="btn btn-primary">Thêm thể loại</a></p>
    <div class="card" style="max-width:720px;">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th style="width:160px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($genres as $g)
                    <tr>
                        <td>{{ $g->id }}</td>
                        <td>{{ $g->name }}</td>
                        <td class="row-actions">
                            <a class="btn btn-outline" href="{{ route('admin.genres.edit', $g->id) }}">Sửa</a>
                            <form action="{{ route('admin.genres.destroy', $g->id) }}" method="post" style="display:inline;" onsubmit="return confirm('Xóa thể loại này?');">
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
