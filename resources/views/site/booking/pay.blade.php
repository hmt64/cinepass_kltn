@extends('layouts.site')

@section('title', 'Thanh toán QR (demo)')

@push('styles')
<style>
    .cp-pay-timer { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 16px; margin-bottom: 18px; font-size: 15px; }
    .cp-pay-timer--warn { border-color: #f59e0b; color: #fde68a; }
    .cp-pay-timer--danger { border-color: #dc2626; color: #fecaca; }
    .cp-pay-qr-step { text-align: center; margin-bottom: 24px; }
    .cp-pay-qr-step p { color: #94a3b8; margin-bottom: 14px; }
    .cp-pay-reveal { margin-top: 16px; }
    .cp-pay-step2 { display: none; margin-top: 28px; padding-top: 28px; border-top: 1px solid #334155; }
    .cp-pay-step2.is-visible { display: block; }
    .cp-pay-count { font-weight: 700; color: #facc15; font-variant-numeric: tabular-nums; }
</style>
@endpush

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="cp-panel-pay">
            <h1>Thanh toán chuyển khoản (demo)</h1>
            <p class="cp-panel-pay__hint">Sau khi chọn ghế, bạn có <strong>{{ $paymentTimeoutMinutes }} phút</strong> để hoàn tất thanh toán. Hết thời gian, đơn chờ sẽ tự hủy và ghế được nhả.</p>

            <div id="cp-pay-timer" class="cp-pay-timer" role="status">
                Thời gian còn lại: <span class="cp-pay-count" id="cp-pay-countdown">—</span>
            </div>
            <div id="cp-pay-warn" class="cp-pay-timer cp-pay-timer--warn" style="display:none;" role="alert">
                Còn 2 phút để thanh toán — nếu quá thời gian đơn sẽ bị hủy.
            </div>

            @if($errors->has('pay'))
                <p class="cp-alert">{{ $errors->first('pay') }}</p>
            @endif

            <div class="cp-pay-qr-step">
                <p><strong>Bước 1:</strong> Quét mã QR minh họa bằng app ngân hàng (demo). Sau khi quét xong, bấm nút bên dưới để mở phần thanh toán và xác nhận.</p>
                <div class="cp-pay-qr">
                    <img src="{{ $qrUrl }}" width="220" height="220" alt="Mã QR thanh toán demo" loading="lazy">
                    <span class="cp-pay-qr__caption">QR minh họa — không liên kết ngân hàng thật</span>
                </div>
                <div class="cp-pay-reveal">
                    <button type="button" class="cp-btn cp-btn--primary" id="cp-pay-after-scan">Tôi đã quét mã QR — hiển thị thanh toán</button>
                </div>
            </div>

            <div class="cp-pay-step2" id="cp-pay-step2">
                <p class="cp-panel-pay__hint" style="margin-bottom:16px;"><strong>Bước 2:</strong> Chuyển khoản theo thông tin (giả lập), sau đó bấm <strong>Đã chuyển khoản</strong> để kích hoạt vé.</p>

                <div class="cp-pay-grid">
                    <div class="cp-pay-info" style="grid-column: 1 / -1;">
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
                        @if(! empty($ticket->combo))
                            <p><strong>Bắp nước:</strong> {{ $ticket->combo }}</p>
                        @endif
                    </div>
                </div>

                <form method="post" action="{{ route('booking.pay.complete') }}" class="cp-pay-actions" id="cp-pay-complete-form">
                    @csrf
                    <button type="submit" class="cp-btn cp-btn--primary cp-btn--block" id="cp-pay-submit-btn">Tôi đã chuyển khoản — hoàn tất đơn</button>
                </form>
            </div>

            <p class="cp-panel-pay__footer">Sau khi hoàn tất, trạng thái vé chuyển sang <strong>đã thanh toán</strong> và hệ thống gửi email xác nhận tới địa chỉ tài khoản của bạn.</p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var expiresMs = Date.parse(@json($paymentExpiresAt));
    var warnSec = {{ (int) $paymentWarnSeconds }};
    var timerEl = document.getElementById('cp-pay-timer');
    var warnEl = document.getElementById('cp-pay-warn');
    var countEl = document.getElementById('cp-pay-countdown');
    var step2 = document.getElementById('cp-pay-step2');
    var scanBtn = document.getElementById('cp-pay-after-scan');
    var submitBtn = document.getElementById('cp-pay-submit-btn');

    if (scanBtn && step2) {
        scanBtn.addEventListener('click', function () {
            step2.classList.add('is-visible');
            scanBtn.setAttribute('disabled', 'disabled');
            scanBtn.textContent = 'Đã mở phần thanh toán';
        });
    }

    function pad(n) { return n < 10 ? '0' + n : '' + n; }

    var poll = null;
    function tick() {
        var now = Date.now();
        var left = Math.floor((expiresMs - now) / 1000);
        if (left <= 0) {
            countEl.textContent = '0:00';
            if (timerEl) timerEl.classList.add('cp-pay-timer--danger');
            if (submitBtn) submitBtn.disabled = true;
            if (warnEl) warnEl.style.display = 'block';
            if (poll) clearInterval(poll);
            window.location.reload();
            return;
        }
        var m = Math.floor(left / 60);
        var s = left % 60;
        countEl.textContent = m + ':' + pad(s);
        if (left <= warnSec && warnEl) warnEl.style.display = 'block';
        if (left <= warnSec && timerEl) timerEl.classList.add('cp-pay-timer--warn');
    }

    if (countEl && !isNaN(expiresMs)) {
        tick();
        poll = setInterval(tick, 1000);
    }
})();
</script>
@endpush
