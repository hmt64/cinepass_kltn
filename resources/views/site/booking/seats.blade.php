@extends('layouts.site')

@section('title', 'Chọn ghế')

@section('content')
    <div class="cp-page cp-page--compact">
        <div class="container cp-page__inner" style="max-width:1100px;">
            @if($errors->has('seats'))
                <p class="cp-alert">{{ $errors->first('seats') }}</p>
            @endif

            <form method="post" action="{{ url()->current() }}?{{ http_build_query(request()->only(['schedule_id','slot_id'])) }}">
                @csrf
                <div class="cp-seat-legend" aria-label="Chú thích màu ghế">
                    <span class="cp-seat-legend__title">Chú thích:</span>
                    <span class="cp-seat-legend__item"><span class="cp-seat-legend__swatch cp-seat-legend__swatch--free"></span> Ghế trống</span>
                    <span class="cp-seat-legend__item"><span class="cp-seat-legend__swatch cp-seat-legend__swatch--picked"></span> Ghế bạn đang chọn</span>
                    <span class="cp-seat-legend__item"><span class="cp-seat-legend__swatch cp-seat-legend__swatch--held"></span> Đang chờ thanh toán (người khác)</span>
                    <span class="cp-seat-legend__item"><span class="cp-seat-legend__swatch cp-seat-legend__swatch--paid"></span> Đã thanh toán / đã dùng</span>
                </div>
                @include('partials.seat-map', ['seatStatuses' => $seatStatuses, 'seatRows' => $seatRows])

                <div class="cp-seat-summary">
                    <p><strong>Phim:</strong> {{ $summary->tieu_de }}</p>
                    <p><strong>Ngày:</strong> {{ $summary->ngay_chieu }}</p>
                    <p><strong>Giờ:</strong> {{ $summary->thoi_gian_chieu }}</p>
                    <p><strong>Tạm tính:</strong> <span id="price-display">0</span> VND</p>
                    <input type="hidden" name="giaghe" id="giaghe" value="0">
                    <div id="hidden-seats"></div>
                    <div class="cp-seat-actions">
                        <a href="{{ route('booking.schedule', ['movie' => $movie->id, 'schedule_id' => request('schedule_id')]) }}" class="cp-btn cp-btn--ghost">Quay lại</a>
                        <button type="submit" class="cp-btn cp-btn--primary">Tiếp tục</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function rebuild() {
        const holder = document.getElementById('hidden-seats');
        holder.innerHTML = '';
        let total = 0;
        document.querySelectorAll('.sits__place.sits-picked').forEach(function (el) {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ten_ghe[]';
            inp.value = el.dataset.place;
            holder.appendChild(inp);
            total += parseInt(el.dataset.price, 10) || 0;
        });
        document.getElementById('giaghe').value = total;
        document.getElementById('price-display').textContent = total.toLocaleString('vi-VN');
    }
    document.querySelectorAll('.sits__place:not(.sits-state--paid):not(.sits-state--held)').forEach(function (el) {
        el.addEventListener('click', function () {
            el.classList.toggle('sits-picked');
            rebuild();
        });
    });
</script>
@endpush
