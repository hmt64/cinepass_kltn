@extends('layouts.site')

@section('title', 'Chọn bắp nước')

@push('styles')
<style>
    .cp-combo-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); margin-top: 18px; }
    .cp-combo-card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 10px; }
    .cp-combo-card h3 { margin: 0; font-size: 1.05rem; color: #facc15; }
    .cp-combo-card p { margin: 0; color: #cbd5e1; font-size: 0.92rem; line-height: 1.45; }
    .cp-combo-price { font-weight: 700; color: #fbbf24; font-size: 0.98rem; }
    .cp-combo-qty { display: flex; align-items: center; gap: 8px; margin-top: auto; }
    .cp-combo-qty button { width: 34px; height: 34px; border-radius: 8px; background: #334155; color: #fff; border: 0; font-size: 1.1rem; cursor: pointer; }
    .cp-combo-qty button:hover { background: #475569; }
    .cp-combo-qty input { width: 54px; text-align: center; background: #0f172a; color: #f1f5f9; border: 1px solid #475569; border-radius: 8px; height: 34px; font-size: 1rem; -moz-appearance: textfield; }
    .cp-combo-qty input::-webkit-outer-spin-button,
    .cp-combo-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .cp-combo-summary { margin-top: 18px; background: #0f172a; border: 1px solid #334155; border-radius: 12px; padding: 16px 18px; display: flex; flex-wrap: wrap; gap: 18px; align-items: center; justify-content: space-between; }
    .cp-combo-summary strong { color: #facc15; }
    .cp-combo-actions { display: flex; gap: 10px; flex-wrap: wrap; justify-content: flex-end; margin-top: 16px; }
</style>
@endpush

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="container cp-page__inner" style="max-width:1000px;">
            <div class="cp-order-steps">
                <span class="cp-order-step">1 · Lịch &amp; giờ</span>
                <span class="cp-order-step">2 · Ghế</span>
                <span class="cp-order-step is-active">3 · Bắp nước</span>
                <span class="cp-order-step">4 · Xác nhận</span>
            </div>

            <h2 class="page-heading">Chọn bắp nước (tuỳ chọn)</h2>

            <div class="cp-panel-confirm" style="margin-bottom:18px;">
                <p style="margin:0 0 6px;"><strong>Phim:</strong> {{ $flow['tieu_de'] }}</p>
                <p style="margin:0 0 6px;"><strong>Ngày:</strong> {{ $flow['ngay_chieu'] }} — {{ $flow['thoi_gian_chieu'] }}</p>
                <p style="margin:0 0 6px;"><strong>Ghế:</strong> {{ implode(', ', $flow['seats']) }}</p>
                <p style="margin:0;"><strong>Tiền ghế:</strong> {{ number_format((int) ($flow['seat_price'] ?? $flow['price'])) }} VND</p>
            </div>

            <form method="post" action="{{ route('booking.combos') }}">
                @csrf
                <div class="cp-combo-grid">
                    @foreach($combos as $item)
                        @php
                            $key = $item['key'];
                            $current = (int) ($flow['combo_items'][$key]['qty'] ?? 0);
                        @endphp
                        <div class="cp-combo-card" data-price="{{ (int) $item['price'] }}">
                            <h3>{{ $item['name'] }}</h3>
                            <p>{{ $item['desc'] ?? '' }}</p>
                            <span class="cp-combo-price">{{ number_format((int) $item['price']) }} VND</span>
                            <div class="cp-combo-qty">
                                <button type="button" data-step="-1" aria-label="Bớt">−</button>
                                <input type="number" name="qty[{{ $key }}]" value="{{ $current }}" min="0" max="{{ $maxPer }}" inputmode="numeric">
                                <button type="button" data-step="1" aria-label="Thêm">+</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="cp-combo-summary">
                    <div>
                        <div>Tiền bắp nước: <strong id="combo-total">0</strong> VND</div>
                        <div style="color:#94a3b8;font-size:0.9rem;">Tổng tạm tính (ghế + combo): <strong id="grand-total">{{ number_format((int) ($flow['seat_price'] ?? $flow['price'])) }}</strong> VND</div>
                    </div>
                    <div class="cp-combo-actions">
                        <button type="submit" name="skip" value="1" class="cp-btn cp-btn--ghost" formnovalidate>Bỏ qua</button>
                        <button type="submit" class="cp-btn cp-btn--primary">Tiếp tục xác nhận</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var seatPrice = {{ (int) ($flow['seat_price'] ?? $flow['price']) }};
    var totalEl = document.getElementById('combo-total');
    var grandEl = document.getElementById('grand-total');

    function recompute() {
        var sum = 0;
        document.querySelectorAll('.cp-combo-card').forEach(function (card) {
            var price = parseInt(card.dataset.price, 10) || 0;
            var input = card.querySelector('input[type=number]');
            var qty = parseInt(input.value, 10) || 0;
            if (qty < 0) { qty = 0; input.value = 0; }
            sum += price * qty;
        });
        if (totalEl) totalEl.textContent = sum.toLocaleString('vi-VN');
        if (grandEl) grandEl.textContent = (seatPrice + sum).toLocaleString('vi-VN');
    }

    document.querySelectorAll('.cp-combo-qty button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input[type=number]');
            var step = parseInt(btn.dataset.step, 10) || 0;
            var max = parseInt(input.max, 10) || 99;
            var val = (parseInt(input.value, 10) || 0) + step;
            if (val < 0) val = 0;
            if (val > max) val = max;
            input.value = val;
            recompute();
        });
    });
    document.querySelectorAll('.cp-combo-qty input').forEach(function (input) {
        input.addEventListener('input', recompute);
    });

    recompute();

    var skipBtn = document.querySelector('button[name=skip]');
    if (skipBtn) {
        skipBtn.addEventListener('click', function () {
            document.querySelectorAll('.cp-combo-qty input').forEach(function (inp) { inp.value = 0; });
        });
    }
})();
</script>
@endpush
