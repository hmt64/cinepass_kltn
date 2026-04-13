@extends('layouts.admin')

@section('title', 'Thêm rạp')

@section('content')
    <h1>Thêm rạp chiếu</h1>
    <p><a href="{{ route('admin.raps.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.raps.store') }}">
            @csrf
            <label for="name">Tên rạp</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="190">

            <label for="dia_chi">Địa chỉ (tuỳ chọn)</label>
            <textarea id="dia_chi" name="dia_chi" maxlength="500">{{ old('dia_chi') }}</textarea>

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="{{ route('admin.raps.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
