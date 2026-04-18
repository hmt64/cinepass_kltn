@extends('layouts.site')

@section('title', 'Đặt vé thành công')

@push('styles')
<style>
    .cp-success-qr { background: #0f172a; border: 1px dashed #475569; border-radius: 12px; padding: 20px; text-align: center; margin: 18px 0; }
    .cp-success-qr img { background: #fff; padding: 10px; border-radius: 10px; }
    .cp-success-qr p { color: #cbd5e1; font-size: 0.92rem; margin: 12px 0 0; }
    .cp-success-qr a { word-break: break-all; }
</style>
@endpush

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="cp-panel-success">
            <h1>Cảm ơn bạn!</h1>
            <p>Đơn hàng đã hoàn tất, vé đã chuyển sang trạng thái <strong>đã thanh toán</strong>.</p>
            @if(session('booking_email_sent'))
                <p style="color:#86efac;">Đã gửi thông tin vé tới email của bạn.</p>
            @elseif(session('booking_email_notice'))
                <p style="color:#fcd34d;">{{ session('booking_email_notice') }}</p>
            @endif
            <p><strong>Mã hóa đơn:</strong> #{{ $invoiceId }}</p>

            @if($ticket)
                @php
                    $qrUrl = \App\Support\TicketQr::qrImageUrl((int) $ticket->id, 240);
                    $verifyUrl = \App\Support\TicketQr::verifyUrl((int) $ticket->id);
                @endphp
                <div class="cp-success-qr">
                    <img src="{{ $qrUrl }}" width="240" height="240" alt="QR vé #{{ $ticket->id }}" loading="lazy">
                    <p><strong style="color:#facc15;">Quét QR này tại rạp</strong> để hiển thị thông tin vé.</p>
                    <p style="font-size:0.8rem;color:#94a3b8;"><a href="{{ $verifyUrl }}" target="_blank" rel="noopener">{{ $verifyUrl }}</a></p>
                </div>
                <p><strong>Phim:</strong> {{ $ticket->tieu_de }} — <strong>{{ $ticket->ngay_chieu }} {{ $ticket->thoi_gian_chieu }}</strong></p>
                <p><strong>Ghế:</strong> {{ $ticket->ghe }} — <strong>Phòng:</strong> {{ $ticket->tenphong ?? '—' }}</p>
            @endif

            <p style="margin-top:1.25rem;"><a href="{{ route('tickets.index') }}">Xem vé của tôi</a></p>
            <p><a href="{{ route('home') }}" style="color:#94a3b8;font-weight:400;">Về trang chủ</a></p>
        </div>
    </div>
@endsection
