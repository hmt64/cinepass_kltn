<?php

/**
 * Thứ tự ưu tiên chức năng chatbot (theo khảo sát người dùng).
 * Số càng cao = ưu tiên càng cao khi nhiều intent trùng khớp.
 */
return [

    'intent_priority' => [
        'movies_today'     => 100,
        'showtime_query'   => 100,
        'cinema_nearby'    => 95,
        'now_showing'      => 92,
        'combo_promo'      => 91,
        'payment_support'  => 90,
        'account_help'     => 88,
        'age_rating'       => 87,
        'cheapest_movies'  => 75,
        'popular_movies'   => 75,
        'recommend_movie'  => 70,
        'seat_advice'      => 60,
        'booking_guide'    => 50,
        'search_movie'     => 40,
        'movie_detail'     => 30,
        'general_qa'       => 10,
    ],

    'survey_labels' => [
        'movies_today'    => 'Tìm suất chiếu nhanh',
        'cinema_nearby'   => 'Rạp / suất gần nhất',
        'payment_support' => 'Thanh toán, mã giảm giá',
        'recommend_movie' => 'Gợi ý theo sở thích',
        'seat_advice'     => 'Gợi ý vị trí ghế',
        'booking_guide'   => 'Hướng dẫn đặt vé',
        'movie_detail'    => 'Thông tin phim, diễn viên',
        'age_rating'      => 'Giới hạn độ tuổi xem phim',
    ],

];
