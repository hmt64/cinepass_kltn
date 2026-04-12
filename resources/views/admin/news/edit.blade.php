@extends('layouts.admin')

@section('title', 'Sửa tin')

@section('content')
    <h1>Sửa bài tin</h1>
    <p><a href="{{ route('admin.news.index') }}" class="btn btn-outline">← Danh sách</a></p>

    <div class="card">
        <form method="post" action="{{ route('admin.news.update', $article->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <label for="tieu_de">Tiêu đề</label>
            <input id="tieu_de" type="text" name="tieu_de" value="{{ old('tieu_de', $article->tieu_de) }}" required maxlength="500">

            <label for="img">Ảnh đại diện (để trống nếu giữ ảnh hiện tại)</label>
            @if(! empty($article->img))
                <p style="margin:0 0 8px;"><img src="{{ asset('site/imgnews/'.$article->img) }}" alt="" style="max-width:220px;border-radius:8px;border:1px solid #334155;"></p>
            @endif
            <input id="img" type="file" name="img" accept="image/*">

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
