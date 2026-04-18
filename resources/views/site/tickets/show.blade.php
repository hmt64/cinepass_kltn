@extends('layouts.site')

@section('title', 'Chi tiết vé')

@push('styles')
<style>
    .cp-ticket-qr-box { background: #0f172a; border: 1px dashed #475569; border-radius: 12px; padding: 18px; text-align: center; margin: 18px 0; }
    .cp-ticket-qr-box img { background: #fff; padding: 10px; border-radius: 10px; }
    .cp-ticket-qr-box p { color: #94a3b8; font-size: 0.88rem; margin: 10px 0 0; }
    .cp-ticket-qr-box code { color: #facc15; font-size: 0.78rem; word-break: break-all; }
</style>
@endpush

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner" style="max-width:640px;">
            <div class="cp-card">
                <header class="cp-page-header" style="margin-bottom:1rem;">
                    <h1 class="cp-hero-title" style="font-size:1.5rem;">Vé #{{ $ticket->id }}</h1>
                </header>

                @php
                    $qrUrl = \App\Support\TicketQr::qrImageUrl((int) $ticket->id, 240);
                    $verifyUrl = \App\Support\TicketQr::verifyUrl((int) $ticket->id);
                @endphp
                <div class="cp-ticket-qr-box">
                    <img src="{{ $qrUrl }}" width="240" height="240" alt="QR vé #{{ $ticket->id }}" loading="lazy">
                    <p><strong style="color:#facc15;">Quét QR này tại rạp</strong> — hiển thị thông tin vé để kiểm soát.</p>
                    <p><a href="{{ $verifyUrl }}" target="_blank" rel="noopener"><code>{{ $verifyUrl }}</code></a></p>
                </div>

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
