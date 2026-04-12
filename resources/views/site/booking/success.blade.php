@extends('layouts.site')

@section('title', 'Đặt vé thành công')

@section('content')
    <section class="container" style="max-width:640px;margin:60px auto;padding:30px;text-align:center;color:#fff;">
        <h1 style="color:#ffd564;font-family:Oswald,sans-serif;">Cảm ơn bạn!</h1>
        <p>Đơn hàng đã được ghi nhận. Mã hóa đơn: <strong>#{{ $invoiceId }}</strong></p>
        <p><a href="{{ route('tickets.index') }}" style="color:#e2ea3c;">Xem vé của tôi</a></p>
        <p><a href="{{ route('home') }}" style="color:#ccc;">Về trang chủ</a></p>
    </section>
@endsection
