@extends('layouts.admin')

@section('title', 'Đăng tin')

@section('content')
    <h1>Đăng bài tin mới</h1>
    <p><a href="{{ route('admin.news.index') }}" class="btn btn-outline">← Danh sách</a></p>

    <div class="card">
        <form method="post" action="{{ route('admin.news.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="tieu_de">Tiêu đề</label>
            <input id="tieu_de" type="text" name="tieu_de" value="{{ old('tieu_de') }}" required maxlength="500">

            <label for="img">Ảnh đại diện (hiển thị trên danh sách &amp; bài chi tiết)</label>
            <input id="img" type="file" name="img" accept="image/*" required>

            <label for="trich_dan">Trích dẫn ngắn (danh sách tin)</label>
            <textarea id="trich_dan" name="trich_dan" rows="3" maxlength="2000">{{ old('trich_dan') }}</textarea>

            <label for="noi_dung">Nội dung đầy đủ (trang chi tiết)</label>
            <textarea id="noi_dung" name="noi_dung" rows="14" required>{{ old('noi_dung') }}</textarea>

            <p style="margin-top:18px;">
                <button type="submit" class="btn btn-primary">Đăng bài</button>
            </p>
        </form>
    </div>
@endsection
