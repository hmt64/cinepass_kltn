@extends('layouts.admin')

@section('title', 'Thêm phim')

@section('content')
    <h1>Thêm phim</h1>
    <div class="card" style="max-width:640px;">
        <form method="post" action="{{ route('admin.movies.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="tieu_de">Tiêu đề</label>
            <input id="tieu_de" type="text" name="tieu_de" value="{{ old('tieu_de') }}" required>

            <label for="daodien">Đạo diễn</label>
            <input id="daodien" type="text" name="daodien" value="{{ old('daodien') }}" required>

            <label for="dienvien">Diễn viên</label>
            <input id="dienvien" type="text" name="dienvien" value="{{ old('dienvien') }}" required>

            <label for="quoc_gia">Quốc gia</label>
            <input id="quoc_gia" type="text" name="quoc_gia" value="{{ old('quoc_gia') }}" required>

            <label for="gia_han_tuoi">Giới hạn tuổi</label>
            <input id="gia_han_tuoi" type="text" name="gia_han_tuoi" value="{{ old('gia_han_tuoi', 'P') }}" required>

            <label for="thoi_luong_phim">Thời lượng (phút)</label>
            <input id="thoi_luong_phim" type="number" name="thoi_luong_phim" value="{{ old('thoi_luong_phim') }}" required min="1">

            <label for="date_phat_hanh">Ngày phát hành</label>
            <input id="date_phat_hanh" type="date" name="date_phat_hanh" value="{{ old('date_phat_hanh') }}" required>

            <label for="id_loai">Thể loại</label>
            <select id="id_loai" name="id_loai" required>
                <option value="">— Chọn —</option>
                @foreach($genres as $g)
                    <option value="{{ $g->id }}" @selected((string) old('id_loai') === (string) $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>

            <label for="link_trailer">Link trailer (tuỳ chọn)</label>
            <input id="link_trailer" type="text" name="link_trailer" value="{{ old('link_trailer') }}" placeholder="https://www.youtube.com/watch?v=... hoặc mã iframe">
            <p style="font-size:12px;color:#94a3b8;margin-top:4px;">Dán URL YouTube (watch hoặc youtu.be) — trang chi tiết sẽ nhúng video tự động.</p>

            <label for="mo_ta">Mô tả</label>
            <textarea id="mo_ta" name="mo_ta" required>{{ old('mo_ta') }}</textarea>

            <label for="img">Ảnh poster</label>
            <input id="img" type="file" name="img" accept="image/*" required style="max-width:100%;">

            <div style="margin-top:22px;display:flex;gap:10px;">
                <button type="submit" class="btn btn-primary">Lưu</button>
                <a href="{{ route('admin.movies.index') }}" class="btn btn-secondary">Hủy</a>
            </div>
        </form>
    </div>
@endsection
