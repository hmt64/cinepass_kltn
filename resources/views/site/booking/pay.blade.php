@extends('layouts.site')

@section('title', 'Thanh toán QR (demo)')

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="cp-panel-pay">
            <h1>Thanh toán chuyển khoản (demo)</h1>
            <p class="cp-panel-pay__hint">Đây là luồng giả lập: quét QR hoặc chuyển theo thông tin bên dưới, sau đó bấm <strong>Đã chuyển khoản</strong> để kích hoạt vé và nhận email.</p>

            @if($errors->has('pay'))
                <p class="cp-alert">{{ $errors->first('pay') }}</p>
            @endif

            <div class="cp-pay-grid">
                <div class="cp-pay-qr">
                    <img src="{{ $qrUrl }}" width="220" height="220" alt="Mã QR thanh toán demo" loading="lazy">
                    <span class="cp-pay-qr__caption">QR minh họa — không liên kết ngân hàng thật</span>
                </div>
                <div class="cp-pay-info">
                    <p><strong>Mã hóa đơn:</strong> #{{ $invoiceId }}</p>
                    <p><strong>Mã vé:</strong> #{{ $ticket->id }}</p>
                    <p><strong>Số tiền:</strong> {{ number_format((int) $ticket->price) }} VND</p>
                    <hr class="cp-pay-divider">
                    <p><strong>Ngân hàng:</strong> {{ $bank['bank_name'] ?? '—' }}</p>
                    <p><strong>Số tài khoản:</strong> {{ $bank['account_number'] ?? '—' }}</p>
                    <p><strong>Chủ TK:</strong> {{ $bank['account_holder'] ?? '—' }}</p>
                    <p><strong>Nội dung CK:</strong> <code class="cp-pay-code">CINEPASS HD{{ $invoiceId }}</code></p>
                    <hr class="cp-pay-divider">
                    <p><strong>Phim:</strong> {{ $ticket->tieu_de }}</p>
                    <p><strong>Suất:</strong> {{ $ticket->ngay_chieu }} — {{ $ticket->thoi_gian_chieu }}</p>
                    <p><strong>Ghế:</strong> {{ $ticket->ghe }}</p>
                </div>
            </div>

            <form method="post" action="{{ route('booking.pay.complete') }}" class="cp-pay-actions">
                @csrf
                <button type="submit" class="cp-btn cp-btn--primary cp-btn--block">Tôi đã chuyển khoản — hoàn tất đơn</button>
            </form>
            <p class="cp-panel-pay__footer">Sau khi hoàn tất, trạng thái vé chuyển sang <strong>đã thanh toán</strong> và hệ thống gửi email xác nhận tới địa chỉ tài khoản của bạn.</p>
        </div>
    </div>
@endsection
