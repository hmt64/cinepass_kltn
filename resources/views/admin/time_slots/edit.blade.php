@extends('layouts.admin')

@section('title', 'Sửa khung giờ')

@section('content')
    <h1>Sửa khung giờ chiếu</h1>
    <p><a href="{{ route('admin.time-slots.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.time-slots.update', $slot->id) }}">
            @csrf
            @method('PUT')
            <label for="id_lich_chieu">Lịch chiếu (phim + ngày)</label>
            <select id="id_lich_chieu" name="id_lich_chieu" required>
                @foreach($schedules as $l)
                    <option value="{{ $l->id }}" @selected((int)old('id_lich_chieu', $slot->id_lich_chieu) === (int)$l->id)>
                        {{ $l->tieu_de }} — {{ $l->ngay_chieu }}@if(!empty($l->ten_rap)) — {{ $l->ten_rap }}@endif
                    </option>
                @endforeach
            </select>

            <label for="id_phong">Phòng chiếu</label>
            <select id="id_phong" name="id_phong" required>
                @foreach($rooms as $p)
                    <option value="{{ $p->id }}" @selected((int)old('id_phong', $slot->id_phong) === (int)$p->id)>{{ $p->name }}</option>
                @endforeach
            </select>

            <label for="thoi_gian_chieu">Giờ chiếu</label>
            <input type="text" id="thoi_gian_chieu" name="thoi_gian_chieu" value="{{ old('thoi_gian_chieu', $slot->thoi_gian_chieu) }}" required maxlength="32">

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="{{ route('admin.time-slots.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
