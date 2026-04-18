@extends('layouts.admin')

@section('title', 'Thêm combo')

@section('content')
    <h1>Thêm combo bắp nước</h1>
    <p><a href="{{ route('admin.combos.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:560px;">
        <form method="post" action="{{ route('admin.combos.store') }}">
            @csrf

            <label for="ten">Tên</label>
            <input type="text" id="ten" name="ten" value="{{ old('ten') }}" required maxlength="190">

            <label for="slug">Slug (tuỳ chọn)</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug') }}" maxlength="80" placeholder="Bỏ trống để tự tạo từ tên">
            <p style="font-size:12px;color:#94a3b8;margin-top:4px;">Chỉ ký tự chữ/số/gạch dưới. Dùng để định danh nội bộ.</p>

            <label for="mo_ta">Mô tả (ngắn)</label>
            <textarea id="mo_ta" name="mo_ta" maxlength="500">{{ old('mo_ta') }}</textarea>

            <label for="gia">Giá (VND)</label>
            <input type="number" id="gia" name="gia" value="{{ old('gia', 0) }}" required min="0" max="100000000" step="1000">

            <label for="thu_tu">Thứ tự hiển thị</label>
            <input type="number" id="thu_tu" name="thu_tu" value="{{ old('thu_tu', 100) }}" min="0" max="9999">

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="{{ route('admin.combos.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
