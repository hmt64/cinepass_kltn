<?php

namespace App\Support;

class TicketQr
{
    /** Tạo chữ ký ngắn (HMAC rút gọn) cho id vé — dùng APP_KEY làm secret. */
    public static function signature(int $ticketId): string
    {
        $secret = (string) config('app.key');
        $raw = hash_hmac('sha256', 'cinepass|ticket|'.$ticketId, $secret, true);

        return rtrim(strtr(base64_encode(substr($raw, 0, 9)), '+/', '-_'), '=');
    }

    public static function verify(int $ticketId, string $sig): bool
    {
        return hash_equals(self::signature($ticketId), $sig);
    }

    public static function verifyUrl(int $ticketId): string
    {
        return route('tickets.verify', [
            'ticket' => $ticketId,
            'sig' => self::signature($ticketId),
        ]);
    }

    /** URL ảnh QR (dịch vụ công cộng api.qrserver.com). */
    public static function qrImageUrl(int $ticketId, int $size = 220): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size='.$size.'x'.$size.'&data='.rawurlencode(self::verifyUrl($ticketId));
    }
}
