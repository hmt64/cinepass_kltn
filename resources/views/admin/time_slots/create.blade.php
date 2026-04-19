@extends('layouts.admin')

@section('title', 'Thêm khung giờ')

@section('content')
    <h1>Thêm khung giờ chiếu</h1>
    <p><a href="{{ route('admin.time-slots.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.time-slots.store') }}">
            @csrf
            <label for="id_lich_chieu">Lịch chiếu (phim + ngày)</label>
            <select id="id_lich_chieu" name="id_lich_chieu" required>
                <option value="">— Chọn —</option>
                @foreach($schedules as $l)
                    <option value="{{ $l->id }}" @selected((int)old('id_lich_chieu') === (int)$l->id)>
                        {{ $l->tieu_de }} — {{ $l->ngay_chieu }}@if(!empty($l->ten_rap)) — {{ $l->ten_rap }}@endif
                    </option>
                @endforeach
            </select>

            <label for="id_phong">Phòng chiếu</label>
            <select id="id_phong" name="id_phong" required>
                <option value="">— Chọn phòng —</option>
                @foreach($rooms as $p)
                    <option value="{{ $p->id }}" @selected((int)old('id_phong') === (int)$p->id)>{{ $p->name }}</option>
                @endforeach
            </select>

            <label for="thoi_gian_chieu">Giờ chiếu</label>
            <input type="text" id="thoi_gian_chieu" name="thoi_gian_chieu" value="{{ old('thoi_gian_chieu') }}" required maxlength="32" placeholder="VD: 14:30:00 hoặc 19:00">
            <p style="font-size:12px;color:#94a3b8;margin-top:4px;">Phòng phải thuộc <strong>cùng rạp</strong> với lịch đã chọn (hệ thống sẽ từ chối nếu khác rạp). Giờ chiếu: định dạng như trong CSDL (thường HH:MM:SS).</p>

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="{{ route('admin.time-slots.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
