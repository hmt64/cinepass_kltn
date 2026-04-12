@extends('layouts.site')

@section('title', 'Đặt vé thành công')

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="cp-panel-success">
            <h1>Cảm ơn bạn!</h1>
            <p>Đơn hàng đã được ghi nhận.</p>
            <p><strong>Mã hóa đơn:</strong> #{{ $invoiceId }}</p>
            <p style="margin-top:1.25rem;"><a href="{{ route('tickets.index') }}">Xem vé của tôi</a></p>
            <p><a href="{{ route('home') }}" style="color:#94a3b8;font-weight:400;">Về trang chủ</a></p>
        </div>
    </div>
@endsection
