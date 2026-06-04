@extends('layouts.site')

@section('title', 'Đặt vé — '.$movie->tieu_de)

@section('content')
    <div class="cp-page cp-booking-page">
        <div class="container cp-page__inner" style="max-width:1000px;">
            <div class="cp-order-steps">
                <span class="cp-order-step is-active">1 · Chọn lịch &amp; giờ</span>
            </div>

            <h2 class="page-heading">Phim bạn chọn</h2>
            <div class="cp-film-pill">
                <strong>Phim:</strong> <span style="color:#facc15;">{{ $movie->tieu_de }}</span>
            </div>
            @if(session('booking_login_ok'))
                <p class="cp-hint" style="font-style:normal;color:#86efac;margin-top:8px;">Đăng nhập thành công. Vui lòng chọn suất chiếu để tiếp tục.</p>
            @endif

            @php
                $daysVn = ['Monday'=>'Thứ Hai','Tuesday'=>'Thứ Ba','Wednesday'=>'Thứ Tư','Thursday'=>'Thứ Năm','Friday'=>'Thứ Sáu','Saturday'=>'Thứ Bảy','Sunday'=>'Chủ Nhật'];
            @endphp

            <div class="cp-booking-panel">
                <h3 class="cp-booking-panel__title">Lịch chiếu</h3>
                <div class="cp-date-row">
                    @forelse($schedules as $l)
                        @php
                            $ngay = substr((string) $l->ngay_chieu, 0, 10);
                            $ts = strtotime($ngay);
                            $df = date('d/m', $ts);
                            $dayEn = date('l', $ts);
                            $dayVn = $daysVn[$dayEn] ?? $dayEn;
                            $active = (int) $activeScheduleId === (int) $l->id ? 'active' : '';
                        @endphp
                        @php
                            $dateLink = ['movie' => $movie->id, 'schedule_id' => $l->id];
                            if (! empty($selectedRap)) {
                                $dateLink['rap_id'] = $selectedRap->id;
                            }
                        @endphp
                        <a href="{{ route('booking.schedule', $dateLink) }}" class="cp-date-chip {{ $active }}">
                            <span class="cp-date-chip__d">{{ $df }}</span>
                            <span class="cp-date-chip__w">{{ $dayVn }}</span>
                        </a>
                    @empty
                        <p class="cp-hint" style="font-style:normal;color:#fde68a;">Phim hiện chưa có lịch chiếu mới.</p>
                    @endforelse
                </div>

                @if($activeScheduleId > 0)
                    <div class="cp-divider-soft"></div>
                    <h3 class="cp-booking-panel__title">Suất chiếu</h3>
                    <span class="cp-venue-line"><i class="fa fa-map-marker"></i>
                        @if(!empty($selectedRap))
                            {{ $selectedRap->name }}
                        @else
                            CinePass
                        @endif
                    </span>
                    @if($errors->has('booking'))
                        <p class="cp-hint" style="font-style:normal;color:#f87171;">{{ $errors->first('booking') }}</p>
                    @endif
                    <div class="cp-time-row">
                        @forelse($timeSlots as $g)
                            <a href="{{ route('booking.seats', ['movie' => $movie->id, 'schedule_id' => $g->id_lich_chieu, 'slot_id' => $g->id]) }}" class="cp-time-chip">
                                {{ date('H:i', strtotime($g->thoi_gian_chieu)) }}
                            </a>
                        @empty
                            <p class="cp-hint" style="font-style:normal;">Các suất trong ngày này đã qua hoặc chưa có suất nào.</p>
                        @endforelse
                    </div>
                @else
                    <p class="cp-hint">Vui lòng chọn một ngày phía trên để xem suất chiếu.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
