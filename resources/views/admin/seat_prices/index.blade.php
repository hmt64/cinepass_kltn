@extends('layouts.admin')

@section('title', 'Giá vé theo loại ghế')

@section('content')
    <h1>Giá vé theo loại ghế</h1>
    <p style="color:#94a3b8;max-width:720px;">Giá áp dụng cho từng loại ghế. Khi khách chọn ghế, hệ thống tra mã <code style="color:#facc15;">ma_tier</code> để tính tiền. Hệ thống dùng 3 loại cố định tương ứng sơ đồ ghế hiện tại (hàng A–C: Thường, D–F: VIP, G–H: Sweetbox).</p>

    @if(count($tiers) === 0)
        <div class="card"><p style="color:#fca5a5;">Chưa có bảng <code>loai_ghe</code>. Chạy <code style="color:#facc15;">php artisan migrate</code>.</p></div>
    @else
        @foreach($tiers as $t)
            <div class="card" style="max-width:560px;">
                <form method="post" action="{{ route('admin.seat-prices.update', $t->id) }}">
                    @csrf
                    @method('PUT')
                    <p style="margin:0 0 10px;color:#94a3b8;font-size:13px;">
                        Mã tier: <strong style="color:#facc15;">{{ $t->ma_tier }}</strong>
                        @if((int) $t->ma_tier === 10) (hàng A, B, C + 2 ghế rìa mỗi hàng) @endif
                        @if((int) $t->ma_tier === 20) (giữa hàng D, E, F) @endif
                        @if((int) $t->ma_tier === 30) (giữa hàng G, H — Sweetbox) @endif
                    </p>

                    <label for="ten-{{ $t->id }}">Tên loại ghế</label>
                    <input type="text" id="ten-{{ $t->id }}" name="ten" value="{{ $t->ten }}" required maxlength="100">

                    <label for="gia-{{ $t->id }}">Giá (VND)</label>
                    <input type="number" id="gia-{{ $t->id }}" name="gia" value="{{ (int) $t->gia }}" required min="0" max="100000000" step="1000">

                    <p style="margin-top:16px;">
                        <button type="submit" class="btn btn-primary">Lưu</button>
                    </p>
                </form>
            </div>
        @endforeach
    @endif
@endsection
