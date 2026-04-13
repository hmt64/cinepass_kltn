@extends('layouts.site')

@section('title', 'Xác nhận đặt vé')

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="cp-panel-confirm">
            <h1>Xác nhận thông tin</h1>
            <p><strong>Phim:</strong> {{ $flow['tieu_de'] }}</p>
            <p><strong>Ngày chiếu:</strong> {{ $flow['ngay_chieu'] }}</p>
            <p><strong>Giờ:</strong> {{ $flow['thoi_gian_chieu'] }}</p>
            <p><strong>Ghế:</strong> {{ implode(', ', $flow['seats']) }}</p>
            <p><strong>Tổng tiền:</strong> {{ number_format((int) $flow['price']) }} VND</p>
            <form method="post" action="{{ route('booking.confirm') }}" style="margin-top:1.5rem;">
                @csrf
                <button type="submit" class="cp-btn cp-btn--primary cp-btn--block">Tiếp tục thanh toán (QR chuyển khoản demo)</button>
            </form>
            <p style="margin-top:1rem;font-size:0.8rem;color:#94a3b8;">Vé ở trạng thái chờ thanh toán. Ở bước tiếp theo bạn có thời gian giới hạn (mặc định 4 phút); khi còn 2 phút hệ thống sẽ hiển thị cảnh báo — quá hạn đơn sẽ bị hủy.</p>
        </div>
    </div>
@endsection
