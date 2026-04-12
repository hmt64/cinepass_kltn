@extends('layouts.admin')

@section('title', 'Sửa tin')

@section('content')
    <h1>Sửa bài tin</h1>
    <p><a href="{{ route('admin.news.index') }}" class="btn btn-outline">← Danh sách</a></p>

    <div class="card">
        <form method="post" action="{{ route('admin.news.update', $article->id) }}">
            @csrf
            @method('PUT')
            <label for="tieu_de">Tiêu đề</label>
            <input id="tieu_de" type="text" name="tieu_de" value="{{ old('tieu_de', $article->tieu_de) }}" required maxlength="500">

            <label for="trich_dan">Trích dẫn</label>
            <textarea id="trich_dan" name="trich_dan" rows="3" maxlength="2000">{{ old('trich_dan', $article->trich_dan) }}</textarea>

            <label for="noi_dung">Nội dung</label>
            <textarea id="noi_dung" name="noi_dung" rows="14" required>{{ old('noi_dung', $article->noi_dung) }}</textarea>

            <p style="margin-top:18px;">
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            </p>
        </form>
    </div>
@endsection
