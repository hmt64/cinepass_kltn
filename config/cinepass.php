<?php

return [
    /** Thời gian chờ thanh toán sau khi tạo vé chờ (phút) */
    'booking_payment_timeout_minutes' => (int) env('BOOKING_PAY_TIMEOUT_MIN', 4),
    /** Hiển thị cảnh báo khi còn ít nhất số giây này */
    'booking_payment_warn_seconds' => (int) env('BOOKING_PAY_WARN_SEC', 120),

    /** Thông tin chuyển khoản giả (trang thanh toán QR demo) */
    /** Số ngày kể từ ngày đăng: bài vẫn hiện nhãn "Mới" trên danh sách tin */
    'news_new_within_days' => (int) env('NEWS_NEW_DAYS', 3),

    'fake_bank_transfer' => [
        'bank_name' => 'Ngân hàng TMCP Demo Việt Nam',
        'account_number' => '0123 4567 890',
        'account_holder' => 'CONG TY CINEPASS DEMO',
    ],

    'seat_rows' => [
        'A' => [[10, 10], [9, 10], [8, 10], [7, 10], [6, 10], [5, 10], [4, 10], [3, 10], [2, 10], [1, 10]],
        'B' => [[10, 10], [9, 10], [8, 10], [7, 10], [6, 10], [5, 10], [4, 10], [3, 10], [2, 10], [1, 10]],
        'C' => [[10, 10], [9, 10], [8, 10], [7, 10], [6, 10], [5, 10], [4, 10], [3, 10], [2, 10], [1, 10]],
        'D' => [[10, 10], [9, 10], [8, 20], [7, 20], [6, 20], [5, 20], [4, 20], [3, 20], [2, 20], [1, 10]],
        'E' => [[10, 10], [9, 10], [8, 20], [7, 20], [6, 20], [5, 20], [4, 20], [3, 20], [2, 20], [1, 10]],
        'F' => [[10, 10], [9, 10], [8, 20], [7, 20], [6, 20], [5, 20], [4, 20], [3, 20], [2, 20], [1, 10]],
        'G' => [[10, 10], [9, 10], [8, 30], [7, 30], [6, 30], [5, 30], [4, 30], [3, 30], [2, 30], [1, 10]],
        'H' => [[10, 10], [9, 10], [8, 30], [7, 30], [6, 30], [5, 30], [4, 30], [3, 30], [2, 30], [1, 10]],
    ],
];
