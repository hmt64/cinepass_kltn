@extends('layouts.admin')

@section('title', 'Thêm lịch chiếu')

@section('content')
    <h1>Thêm lịch chiếu</h1>
    <p><a href="{{ route('admin.schedules.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.schedules.store') }}">
            @csrf
            <label for="id_phim">Phim</label>
            <select id="id_phim" name="id_phim" required>
                <option value="">— Chọn phim —</option>
                @foreach($movies as $m)
                    <option value="{{ $m->id }}" @selected((int)old('id_phim') === (int)$m->id)>{{ $m->tieu_de }}</option>
                @endforeach
            </select>

            <label for="ngay_chieu">Ngày chiếu</label>
            <input type="date" id="ngay_chieu" name="ngay_chieu" value="{{ old('ngay_chieu', $minDate) }}" min="{{ $minDate }}" required>
            <p style="font-size:12px;color:#94a3b8;margin-top:4px;">Chỉ nhận ngày hôm nay trở đi. Lịch ngày quá khứ sẽ không hiển thị cho khách đặt vé.</p>

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
    <p style="color:#94a3b8;font-size:13px;max-width:520px;">Sau đó thêm <a href="{{ route('admin.time-slots.create') }}">khung giờ chiếu</a> cho từng lịch.</p>
@endsection
