@extends('layouts.admin')

@section('title', 'Sửa phòng')

@section('content')
    <h1>Sửa phòng chiếu</h1>
    <p><a href="{{ route('admin.rooms.index') }}" class="btn btn-outline">← Danh sách</a></p>
    <div class="card" style="max-width:520px;">
        <form method="post" action="{{ route('admin.rooms.update', $room->id) }}">
            @csrf
            @method('PUT')
            <label for="name">Tên phòng</label>
            <input type="text" id="name" name="name" value="{{ old('name', $room->name) }}" required maxlength="190">

            @if($hasRap)
                <label for="id_rap">Rạp</label>
                <select id="id_rap" name="id_rap" required>
                    @foreach($raps as $r)
                        <option value="{{ $r->id }}" @selected((int)old('id_rap', $room->id_rap ?? 0) === (int)$r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            @endif

            <p style="margin-top:20px;">
                <button type="submit" class="btn btn-primary">Cập nhật</button>
                <a href="{{ route('admin.rooms.index') }}" class="btn btn-secondary">Hủy</a>
            </p>
        </form>
    </div>
@endsection
