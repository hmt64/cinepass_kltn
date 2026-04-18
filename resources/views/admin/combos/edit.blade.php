@extends('layouts.admin')

@section('title', 'Sửa combo')

@section('content')
    <h1>Sửa combo bắp nước</h1>
    <p><a href="{{ route('admin.combos.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:560px;">
        <form method="post" action="{{ route('admin.combos.update', $combo->id) }}">
            @csrf
            @method('PUT')

            <label for="ten">Tên</label>
            <input type="text" id="ten" name="ten" value="{{ old('ten', $combo->ten) }}" required maxlength="190">

            <label for="slug">Slug</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $combo->slug) }}" required maxlength="80">

            <label for="mo_ta">Mô tả</label>
            <textarea id="mo_ta" name="mo_ta" maxlength="500">{{ old('mo_ta', $combo->mo_ta) }}</textarea>

            <label for="gia">Giá (VND)</label>
            <input type="number" id="gia" name="gia" value="{{ old('gia', (int) $combo->gia) }}" required min="0" max="100000000" step="1000">

            <label for="thu_tu">Thứ tự hiển thị</label>
            <input type="number" id="thu_tu" name="thu_tu" value="{{ old('thu_tu', (int) $combo->thu_tu) }}" min="0" max="9999">

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="{{ route('admin.combos.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
