<?php

return [
    /**
     * Múi giờ dùng khi so sánh suất chiếu (ngày/giờ trong DB là giờ rạp).
     * Nên trùng với giờ địa phương rạp (VD Việt Nam). Có thể ghi đè bằng env CINEPASS_TIMEZONE.
     */
    'cinema_timezone' => env('CINEPASS_TIMEZONE', 'Asia/Ho_Chi_Minh'),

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

    /** Bắp nước / combo — khách chọn sau khi chọn ghế. Số lượng tối đa / món: max_per_item. */
    'combos_max_per_item' => 10,
    'combos' => [
        [
            'key' => 'combo_doi',
            'name' => 'Combo Đôi',
            'desc' => '1 bắp lớn + 2 Coca lớn',
            'price' => 129000,
        ],
        [
            'key' => 'combo_solo',
            'name' => 'Combo Solo',
            'desc' => '1 bắp vừa + 1 Coca vừa',
            'price' => 89000,
        ],
        [
            'key' => 'bap_lon',
            'name' => 'Bắp rang bơ — lớn',
            'desc' => 'Bắp cỡ lớn',
            'price' => 65000,
        ],
        [
            'key' => 'bap_vua',
            'name' => 'Bắp rang bơ — vừa',
            'desc' => 'Bắp cỡ vừa',
            'price' => 50000,
        ],
        [
            'key' => 'coca_lon',
            'name' => 'Coca-Cola — lớn',
            'desc' => 'Ly 32oz',
            'price' => 39000,
        ],
        [
            'key' => 'coca_vua',
            'name' => 'Coca-Cola — vừa',
            'desc' => 'Ly 22oz',
            'price' => 29000,
        ],
        [
            'key' => 'nuoc_suoi',
            'name' => 'Nước suối',
            'desc' => 'Chai 500ml',
            'price' => 15000,
        ],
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
