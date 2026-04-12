@extends('layouts.site')

@section('title', 'Chi tiết vé')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner" style="max-width:640px;">
            <div class="cp-card">
                <header class="cp-page-header" style="margin-bottom:1rem;">
                    <h1 class="cp-hero-title" style="font-size:1.5rem;">Vé #{{ $ticket->id }}</h1>
                </header>
                <p><strong style="color:#facc15;">Phim</strong> {{ $ticket->tieu_de }}</p>
                <p><strong style="color:#facc15;">Ngày chiếu</strong> {{ $ticket->ngay_chieu }}</p>
                <p><strong style="color:#facc15;">Giờ</strong> {{ $ticket->thoi_gian_chieu }}</p>
                <p><strong style="color:#facc15;">Phòng</strong> {{ $ticket->tenphong }}</p>
                <p><strong style="color:#facc15;">Ghế</strong> {{ $ticket->ghe }}</p>
                <p><strong style="color:#facc15;">Combo</strong> {{ $ticket->combo ?: '—' }}</p>
                <p><strong style="color:#facc15;">Giá</strong> {{ number_format((float) $ticket->price) }} VND</p>
                <p><strong style="color:#facc15;">Trạng thái</strong> {{ $ticket->trang_thai }}</p>

                @if((int) $ticket->trang_thai !== 3)
                    <form method="post" action="{{ route('tickets.cancel', ['ticket' => $ticket->id]) }}" onsubmit="return confirm('Hủy vé này?');" style="margin-top:1.5rem;">
                        @csrf
                        <button type="submit" name="capnhat" value="1" class="cp-btn" style="background:#dc2626;color:#fff;">Hủy vé</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
