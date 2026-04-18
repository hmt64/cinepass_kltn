@extends('layouts.admin')

@section('title', 'Sửa lịch chiếu')

@section('content')
    <h1>Sửa lịch chiếu</h1>
    <p><a href="{{ route('admin.schedules.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.schedules.update', $schedule->id) }}">
            @csrf
            @method('PUT')
            <label for="id_phim">Phim</label>
            <select id="id_phim" name="id_phim" required>
                @foreach($movies as $m)
                    <option value="{{ $m->id }}" @selected((int)old('id_phim', $schedule->id_phim) === (int)$m->id)>{{ $m->tieu_de }}</option>
                @endforeach
            </select>

            @php
                $currentDate = substr((string) $schedule->ngay_chieu, 0, 10);
                $isPast = $currentDate !== '' && $currentDate < $minDate;
            @endphp
            <label for="ngay_chieu">Ngày chiếu</label>
            <input type="date" id="ngay_chieu" name="ngay_chieu" value="{{ old('ngay_chieu', $currentDate) }}" min="{{ $minDate }}" required>
            @if($isPast)
                <p style="font-size:12px;color:#fca5a5;margin-top:4px;">Ngày hiện tại <strong>{{ $currentDate }}</strong> đã qua — khách không thể đặt vé. Vui lòng chọn ngày từ <strong>{{ $minDate }}</strong> trở đi.</p>
            @else
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">Chỉ nhận ngày hôm nay trở đi.</p>
            @endif

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
