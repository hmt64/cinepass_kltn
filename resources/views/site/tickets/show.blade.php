@extends('layouts.site')

@section('title', 'Chi tiết vé')

@section('content')
    <section class="container" style="padding:40px 15px;max-width:640px;margin:0 auto;color:#fff;">
        <h1 style="color:#e2ea3c;">Chi tiết vé #{{ $ticket->id }}</h1>
        <p><strong>Phim:</strong> {{ $ticket->tieu_de }}</p>
        <p><strong>Ngày chiếu:</strong> {{ $ticket->ngay_chieu }}</p>
        <p><strong>Giờ:</strong> {{ $ticket->thoi_gian_chieu }}</p>
        <p><strong>Phòng:</strong> {{ $ticket->tenphong }}</p>
        <p><strong>Ghế:</strong> {{ $ticket->ghe }}</p>
        <p><strong>Combo:</strong> {{ $ticket->combo }}</p>
        <p><strong>Giá:</strong> {{ number_format((float) $ticket->price) }} VND</p>
        <p><strong>Trạng thái:</strong> {{ $ticket->trang_thai }}</p>

        @if((int) $ticket->trang_thai !== 3)
            <form method="post" action="{{ route('tickets.cancel', ['ticket' => $ticket->id]) }}" onsubmit="return confirm('Hủy vé này?');" style="margin-top:20px;">
                @csrf
                <button type="submit" name="capnhat" value="1" style="background:#e50914;color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;">Hủy vé</button>
            </form>
        @endif
    </section>
@endsection
