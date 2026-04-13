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

            <label for="ngay_chieu">Ngày chiếu</label>
            <input type="date" id="ngay_chieu" name="ngay_chieu" value="{{ old('ngay_chieu', $schedule->ngay_chieu) }}" required>

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
