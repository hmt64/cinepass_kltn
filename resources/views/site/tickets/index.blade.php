@extends('layouts.site')

@section('title', 'Vé của tôi')

@section('content')
    <div class="cp-page">
        <div class="container cp-page__inner" style="max-width:960px;">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">Vé đã mua</h1>
                <p class="cp-hero-sub">Theo dõi lịch chiếu và trạng thái vé</p>
            </header>
            <div class="cp-table-wrap">
                <table class="cp-table">
                    <thead>
                        <tr>
                            <th>Phim</th>
                            <th>Ngày</th>
                            <th>Giờ</th>
                            <th>Ghế</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tickets as $v)
                            <tr>
                                <td>{{ $v->tieu_de }}</td>
                                <td>{{ $v->ngay_chieu }}</td>
                                <td>{{ $v->thoi_gian_chieu }}</td>
                                <td>{{ $v->ghe }}</td>
                                <td><a href="{{ route('tickets.show', ['ticket' => $v->id]) }}">Chi tiết</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;color:#94a3b8;">Chưa có vé.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
