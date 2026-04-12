@extends('layouts.site')

@section('title', 'Chọn ghế')

@section('content')
    <div class="container" style="background:#0b0f19;min-height:70vh;padding:20px 15px;">
        @if($errors->has('seats'))
            <p style="color:#fff;text-align:center;background:#ff4d4d;padding:12px;max-width:600px;margin:20px auto;border-radius:8px;">{{ $errors->first('seats') }}</p>
        @endif

        <form method="post" action="{{ url()->current() }}?{{ http_build_query(request()->only(['schedule_id','slot_id'])) }}">
            @csrf
            @include('partials.seat-map', ['lockedSeats' => $lockedSeats, 'seatRows' => $seatRows])

            <div class="booking-seat-summary" style="max-width:650px;margin:30px auto;padding:20px 22px;background:#23214a;border-radius:12px;">
                <p><strong>Phim:</strong> {{ $summary->tieu_de }}</p>
                <p><strong>Ngày:</strong> {{ $summary->ngay_chieu }}</p>
                <p><strong>Giờ:</strong> {{ $summary->thoi_gian_chieu }}</p>
                <p><strong>Tạm tính:</strong> <span id="price-display">0</span> VND</p>
                <input type="hidden" name="giaghe" id="giaghe" value="0">
                <div id="hidden-seats"></div>
                <div style="display:flex;justify-content:space-between;margin-top:24px;gap:12px;flex-wrap:wrap;">
                    <a href="{{ route('booking.schedule', ['movie' => $movie->id, 'schedule_id' => request('schedule_id')]) }}" style="border:2px solid #ffd564;color:#ffd564;padding:12px 24px;border-radius:30px;text-decoration:none;">Quay lại</a>
                    <button type="submit" style="background:#ffd564;color:#1a1d29;border:none;padding:12px 40px;border-radius:30px;font-weight:bold;cursor:pointer;">Tiếp tục</button>
                </div>
            </div>
        </form>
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
    document.querySelectorAll('.sits__place:not(.sits-state--not)').forEach(function (el) {
        el.addEventListener('click', function () {
            el.classList.toggle('sits-picked');
            rebuild();
        });
    });
</script>
<style>
    .sits__place.sits-picked { background:#ffd564 !important; color:#0b1220 !important; }
    /* Tránh CSS global (login-ui2 / theme) làm chữ tóm tắt mờ hoặc quá to */
    .booking-seat-summary {
        font-family: Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 15px !important;
        line-height: 1.55 !important;
        color: #f3f4f6 !important;
    }
    .booking-seat-summary p {
        margin: 0 0 10px !important;
        font-size: 15px !important;
        line-height: 1.55 !important;
        color: #f3f4f6 !important;
    }
    .booking-seat-summary p:last-of-type { margin-bottom: 0 !important; }
    .booking-seat-summary strong {
        color: #ffd564 !important;
        font-weight: 700 !important;
    }
    #price-display { color: #fff !important; font-weight: 700 !important; }
</style>
@endpush
