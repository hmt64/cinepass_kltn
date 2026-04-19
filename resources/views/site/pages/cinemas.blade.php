@extends('layouts.site')

@section('title', 'Rạp chiếu')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">Hệ thống rạp</h1>
                <p class="cp-hint" style="font-style:normal;margin-top:8px;">Chọn chi nhánh để xem phim và suất chiếu tương ứng trên toàn site.</p>
            </header>

            @if(count($raps ?? []) > 0)
                <div class="cp-card cp-card--narrow" style="max-width:640px;">
                    <ul style="list-style:none;padding:0;margin:0;">
                        @foreach($raps as $r)
                            <li style="padding:14px 0;border-bottom:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
                                <div>
                                    <strong style="color:#facc15;font-size:1.1rem;">{{ $r->name }}</strong>
                                    @if(!empty($r->dia_chi))
                                        <div style="color:#94a3b8;font-size:0.95rem;margin-top:4px;">{{ $r->dia_chi }}</div>
                                    @endif
                                </div>
                                <form method="post" action="{{ route('cinema.select') }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="rap_id" value="{{ $r->id }}">
                                    <button type="submit" class="cp-btn cp-btn--ghost" style="border:1px solid #facc15;color:#facc15;">
                                        @if(isset($selectedRap) && (int) $selectedRap->id === (int) $r->id)
                                            Đang chọn
                                        @else
                                            Đặt làm rạp mặc định
                                        @endif
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="cp-card cp-card--narrow">
                    <p>Chưa cấu hình chi nhánh trong hệ thống. Vui lòng thêm rạp tại trang quản trị.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
