@extends('layouts.admin')

@section('title', 'Sửa thể loại')

@section('content')
    <h1>Sửa thể loại</h1>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.genres.update', $genre->id) }}">
            @csrf
            @method('PUT')
            <label for="name">Tên thể loại</label>
            <input id="name" type="text" name="name" value="{{ old('name', $genre->name) }}" required maxlength="255">
            <div style="margin-top:20px;display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="{{ route('admin.genres.index') }}" class="btn btn-secondary">Hủy</a>
            </div>
        </form>
    </div>
@endsection
