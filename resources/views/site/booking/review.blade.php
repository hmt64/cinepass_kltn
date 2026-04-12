@extends('layouts.site')

@section('title', 'Xác nhận đặt vé')

@section('content')
    <section class="container" style="max-width:640px;margin:40px auto;padding:20px;color:#fff;background:#23214a;border-radius:12px;">
        <h1 style="font-family:Oswald,sans-serif;color:#ffd564;">Xác nhận thông tin</h1>
        <p><strong>Phim:</strong> {{ $flow['tieu_de'] }}</p>
        <p><strong>Ngày chiếu:</strong> {{ $flow['ngay_chieu'] }}</p>
        <p><strong>Giờ:</strong> {{ $flow['thoi_gian_chieu'] }}</p>
        <p><strong>Ghế:</strong> {{ implode(', ', $flow['seats']) }}</p>
        <p><strong>Tổng tiền:</strong> {{ number_format((int) $flow['price']) }} VND</p>
        <form method="post" action="{{ route('booking.confirm') }}" style="margin-top:24px;">
            @csrf
            <button type="submit" style="background:#ffd564;color:#000;border:none;padding:12px 32px;border-radius:8px;font-weight:bold;cursor:pointer;width:100%;">
                Xác nhận thanh toán tại quầy (tạo vé)
            </button>
        </form>
        <p style="margin-top:16px;font-size:13px;color:#aaa;">Luồng thanh toán MoMo/ngân hàng có thể bổ sung sau; hiện tại hệ thống ghi nhận vé như mã nguồn cũ sau bước thanh toán.</p>
    </section>
@endsection
