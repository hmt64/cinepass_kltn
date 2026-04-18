@extends('layouts.site')

@section('title', 'Vé #'.$ticket->id)

@push('styles')
<style>
    .cp-ticket-verify { max-width: 520px; margin: 0 auto; background: #1e293b; border: 1px solid #334155; border-radius: 16px; padding: 24px 28px; }
    .cp-ticket-verify h1 { margin: 0 0 4px; font-size: 1.4rem; color: #facc15; }
    .cp-ticket-verify .sub { color: #94a3b8; font-size: 0.9rem; margin-bottom: 16px; }
    .cp-ticket-verify p { margin: 6px 0; font-size: 0.98rem; }
    .cp-ticket-verify strong { color: #facc15; }
    .cp-ticket-status { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
    .cp-ticket-status--paid { background: #14532d; color: #86efac; }
    .cp-ticket-status--pending { background: #78350f; color: #fde68a; }
    .cp-ticket-status--cancelled { background: #7f1d1d; color: #fecaca; }
    .cp-ticket-status--used { background: #1e3a8a; color: #bfdbfe; }
</style>
@endpush

@section('content')
    <div class="cp-page">
        <div class="cp-ticket-verify">
            <h1>Vé #{{ $ticket->id }}</h1>
            <p class="sub">Xác minh vé CinePass qua mã QR</p>

            @php
                $status = (int) ($ticket->trang_thai ?? -1);
                $label = match ($status) {
                    0 => ['Chờ thanh toán', 'cp-ticket-status--pending'],
                    1 => ['Đã thanh toán', 'cp-ticket-status--paid'],
                    2 => ['Đã sử dụng', 'cp-ticket-status--used'],
                    3 => ['Đã hủy', 'cp-ticket-status--cancelled'],
                    4 => ['Đã phát hành', 'cp-ticket-status--paid'],
                    default => ['Không xác định', 'cp-ticket-status--cancelled'],
                };
            @endphp
            <p><span class="cp-ticket-status {{ $label[1] }}">{{ $label[0] }}</span></p>

            <hr style="border:none;border-top:1px solid #334155;margin:14px 0;">

            <p><strong>Phim:</strong> {{ $ticket->tieu_de }}</p>
            <p><strong>Ngày chiếu:</strong> {{ $ticket->ngay_chieu }}</p>
            <p><strong>Giờ:</strong> {{ $ticket->thoi_gian_chieu }}</p>
            <p><strong>Phòng:</strong> {{ $ticket->tenphong ?? '—' }}</p>
            <p><strong>Ghế:</strong> {{ $ticket->ghe }}</p>
            @if(! empty($ticket->combo))
                <p><strong>Bắp nước:</strong> {{ $ticket->combo }}</p>
            @endif
            <p><strong>Khách:</strong> {{ $ticket->name ?? '—' }}</p>
            <p><strong>Mã hóa đơn:</strong> #{{ $ticket->id_hd }}</p>
            <p><strong>Tổng tiền:</strong> {{ number_format((int) $ticket->price) }} VND</p>

            <hr style="border:none;border-top:1px solid #334155;margin:14px 0;">
            <p style="font-size:0.85rem;color:#64748b;">Xuất trình vé này tại quầy cùng mã QR nếu được yêu cầu.</p>
        </div>
    </div>
@endsection
