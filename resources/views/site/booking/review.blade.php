@extends('layouts.site')

@section('title', 'Xác nhận đặt vé')

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="cp-panel-confirm">
            <h1>Xác nhận thông tin</h1>
            <p><strong>Phim:</strong> {{ $flow['tieu_de'] }}</p>
            <p><strong>Ngày chiếu:</strong> {{ $flow['ngay_chieu'] }}</p>
            <p><strong>Giờ:</strong> {{ $flow['thoi_gian_chieu'] }}</p>
            <p><strong>Ghế:</strong> {{ implode(', ', $flow['seats']) }} — {{ number_format((int) ($flow['seat_price'] ?? $flow['price'])) }} VND</p>

            @if(! empty($flow['combo_items']))
                <p style="margin-top:6px;"><strong>Bắp nước:</strong></p>
                <ul style="margin:4px 0 10px 18px;color:#cbd5e1;">
                    @foreach($flow['combo_items'] as $ci)
                        <li>{{ $ci['name'] }} × {{ $ci['qty'] }} — {{ number_format((int) $ci['price'] * (int) $ci['qty']) }} VND</li>
                    @endforeach
                </ul>
                <p><strong>Tiền combo:</strong> {{ number_format((int) ($flow['combo_price'] ?? 0)) }} VND</p>
            @else
                <p style="color:#94a3b8;"><strong>Bắp nước:</strong> (không chọn) — <a href="{{ route('booking.combos') }}" style="color:#facc15;">Chọn combo</a></p>
            @endif

            <hr style="border:none;border-top:1px solid #334155;margin:12px 0;">
            <p style="font-size:1.1rem;"><strong>Tổng tiền:</strong> <span style="color:#fbbf24;font-weight:700;">{{ number_format((int) $flow['price']) }} VND</span></p>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:1.5rem;">
                <a href="{{ route('booking.combos') }}" class="cp-btn cp-btn--ghost">← Đổi combo</a>
                <form method="post" action="{{ route('booking.confirm') }}" style="flex:1;min-width:220px;">
                    @csrf
                    <button type="submit" class="cp-btn cp-btn--primary cp-btn--block">Tiếp tục thanh toán (QR chuyển khoản demo)</button>
                </form>
            </div>
            <p style="margin-top:1rem;font-size:0.8rem;color:#94a3b8;">Vé ở trạng thái chờ thanh toán. Ở bước tiếp theo bạn có thời gian giới hạn (mặc định 4 phút); khi còn 2 phút hệ thống sẽ hiển thị cảnh báo — quá hạn đơn sẽ bị hủy.</p>
        </div>
    </div>
@endsection
