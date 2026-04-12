@extends('layouts.site')

@section('title', 'Vé của tôi')

@section('content')
    <section class="container" style="padding:40px 15px;max-width:960px;margin:0 auto;color:#fff;">
        <h1 style="font-family:Oswald,sans-serif;color:#e2ea3c;">Vé đã mua</h1>
        <table style="width:100%;border-collapse:collapse;margin-top:20px;">
            <thead>
                <tr style="text-align:left;border-bottom:1px solid #444;">
                    <th style="padding:8px;">Phim</th>
                    <th>Ngày</th>
                    <th>Giờ</th>
                    <th>Ghế</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $v)
                    <tr style="border-bottom:1px solid #333;">
                        <td style="padding:8px;">{{ $v->tieu_de }}</td>
                        <td>{{ $v->ngay_chieu }}</td>
                        <td>{{ $v->thoi_gian_chieu }}</td>
                        <td>{{ $v->ghe }}</td>
                        <td><a href="{{ route('tickets.show', ['ticket' => $v->id]) }}" style="color:#e2ea3c;">Chi tiết</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa có vé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
