<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vé CinePass</title>
</head>
<body style="margin:0;padding:24px;font-family:Segoe UI,Roboto,sans-serif;background:#0f172a;color:#e2e8f0;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#1e293b;border-radius:12px;overflow:hidden;border:1px solid #334155;">
        <tr>
            <td style="padding:24px 28px;">
                <h1 style="margin:0 0 8px;font-size:22px;color:#fbbf24;">CinePass</h1>
                <p style="margin:0 0 20px;font-size:14px;color:#94a3b8;">Xác nhận thanh toán thành công (QR demo).</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Mã hóa đơn:</strong> #{{ $invoiceId }}</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Mã vé:</strong> #{{ $ticket->id ?? '' }}</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Phim:</strong> {{ $ticket->tieu_de ?? '' }}</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Ngày chiếu:</strong> {{ $ticket->ngay_chieu ?? '' }}</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Giờ:</strong> {{ $ticket->thoi_gian_chieu ?? '' }}</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Phòng:</strong> {{ $ticket->tenphong ?? '—' }}</p>
                <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Ghế:</strong> {{ $ticket->ghe ?? '' }}</p>
                @if(! empty($ticket->combo ?? null))
                    <p style="margin:0 0 6px;font-size:15px;"><strong style="color:#f8fafc;">Bắp nước:</strong> {{ $ticket->combo }}</p>
                @endif
                <p style="margin:16px 0 0;font-size:15px;"><strong style="color:#f8fafc;">Số tiền:</strong> {{ isset($ticket->price) ? number_format((int) $ticket->price) : '0' }} VND</p>
                @if(isset($ticket->id))
                    @php
                        $qrSrc = \App\Support\TicketQr::qrImageUrl((int) $ticket->id, 200);
                        $verifyHref = \App\Support\TicketQr::verifyUrl((int) $ticket->id);
                    @endphp
                    <div style="margin:20px 0 0;text-align:center;">
                        <img src="{{ $qrSrc }}" width="200" height="200" alt="QR vé" style="background:#fff;padding:8px;border-radius:8px;">
                        <p style="margin:10px 0 0;font-size:13px;color:#cbd5e1;">Quét QR này tại rạp để hiển thị thông tin vé</p>
                        <p style="margin:4px 0 0;font-size:11px;"><a href="{{ $verifyHref }}" style="color:#fbbf24;word-break:break-all;">{{ $verifyHref }}</a></p>
                    </div>
                @endif
                <p style="margin:24px 0 0;font-size:13px;color:#64748b;line-height:1.5;">Vui lòng đến rạp trước giờ chiếu và xuất trình mã vé / email này tại quầy nếu cần.</p>
            </td>
        </tr>
    </table>
</body>
</html>
