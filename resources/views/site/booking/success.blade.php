@extends('layouts.site')

@section('title', 'Đặt vé thành công')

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
            <p style="margin-top:1.25rem;"><a href="{{ route('tickets.index') }}">Xem vé của tôi</a></p>
            <p><a href="{{ route('home') }}" style="color:#94a3b8;font-weight:400;">Về trang chủ</a></p>
        </div>
    </div>
@endsection
