@extends('layouts.site')

@section('title', 'Đặt vé — '.$movie->tieu_de)

@push('styles')
<style>
    body, .wrapper { background-color: #0f172a !important; color: #fff !important; }
    .page-heading { color: #e2ea3c !important; }
    .order-step { color: #fff !important; }
    .choose-indector--film { background: #322b62 !important; color: #fff !important; padding: 15px 20px; border-radius: 8px; margin: 20px 0; }
    .custom-booking-wrapper {
        background: linear-gradient(135deg, #322b62 0%, #4a438f 100%); padding: 40px 30px; border-radius: 10px; margin: 30px 0 60px;
    }
    .date-flex-container { display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; margin-bottom: 40px; }
    .date-box-item {
        display: flex; flex-direction: column; justify-content: center; align-items: center; width: 100px; height: 90px;
        border: 2px solid #e2ea3c; border-radius: 6px; text-decoration: none !important; color: #e2ea3c; font-family: Oswald, sans-serif;
    }
    .date-box-item:hover, .date-box-item.active { background: #e2ea3c; color: #322b62; }
    .time-slots-container { display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; }
    .time-slot-btn {
        padding: 10px 25px; border: 1px dashed #e2ea3c; border-radius: 30px; color: #e2ea3c; text-decoration: none !important;
        font-family: Oswald, sans-serif; font-size: 18px;
    }
    .time-slot-btn:hover { background: #e2ea3c; color: #322b62; }
</style>
@endpush

@section('content')
    <div class="wrapper">
        <section class="container" style="max-width:1000px;margin:0 auto;padding:20px 15px;">
            <div class="order-step-area" style="display:flex;justify-content:center;gap:20px;margin-bottom:20px;">
                <div class="order-step first--step">1 Chọn Lịch Chiếu &amp; Thời Gian</div>
            </div>
            <h2 class="page-heading">Phim Bạn Chọn</h2>
            <div class="choose-indector choose-indector--film">
                <strong>Phim Đã Chọn: </strong><span style="color:#e2ea3c;">{{ $movie->tieu_de }}</span>
            </div>

            @php
                $daysVn = ['Monday'=>'Thứ Hai','Tuesday'=>'Thứ Ba','Wednesday'=>'Thứ Tư','Thursday'=>'Thứ Năm','Friday'=>'Thứ Sáu','Saturday'=>'Thứ Bảy','Sunday'=>'Chủ Nhật'];
            @endphp

            <div class="custom-booking-wrapper">
                <h2 style="text-align:center;color:#fff;font-family:Oswald,sans-serif;">LỊCH CHIẾU</h2>
                <div class="date-flex-container">
                    @forelse($schedules as $l)
                        @if($l->ngay_chieu > $realtime)
                            @php
                                $ts = strtotime($l->ngay_chieu);
                                $df = date('d/m', $ts);
                                $dayEn = date('l', $ts);
                                $dayVn = $daysVn[$dayEn] ?? $dayEn;
                                $active = (int)$activeScheduleId === (int)$l->id ? 'active' : '';
                            @endphp
                            <a href="{{ route('booking.schedule', ['movie' => $movie->id, 'schedule_id' => $l->id]) }}" class="date-box-item {{ $active }}">
                                <span style="font-size:26px;font-weight:700;">{{ $df }}</span>
                                <span style="font-size:14px;">{{ $dayVn }}</span>
                            </a>
                        @endif
                    @empty
                        <p style="color:#ffb700;">Phim hiện chưa có lịch chiếu mới.</p>
                    @endforelse
                </div>

                @if($activeScheduleId > 0)
                    <div style="height:1px;background:rgba(255,255,255,0.2);margin:30px 0;"></div>
                    <div style="text-align:center;">
                        <h2 style="color:#fff;font-family:Oswald,sans-serif;">THỜI GIAN CHIẾU</h2>
                        <span style="display:block;margin:12px 0;color:#e2ea3c;"><i class="fa fa-map-marker"></i> RẠP CINEPASS HÀ ĐÔNG</span>
                        <div class="time-slots-container">
                            @forelse($timeSlots as $g)
                                <a href="{{ route('booking.seats', ['movie' => $movie->id, 'schedule_id' => $g->id_lich_chieu, 'slot_id' => $g->id]) }}" class="time-slot-btn">
                                    {{ date('H:i', strtotime($g->thoi_gian_chieu)) }}
                                </a>
                            @empty
                                <p style="color:#ccc;">Không có suất chiếu nào trong ngày này.</p>
                            @endforelse
                        </div>
                    </div>
                @else
                    <p style="text-align:center;color:#e2ea3c;font-style:italic;">* Vui lòng chọn một ngày ở trên để xem các suất chiếu tương ứng.</p>
                @endif
            </div>
        </section>
    </div>
@endsection
