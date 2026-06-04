<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chatbot logging
    |--------------------------------------------------------------------------
    |
    | Mặc định ghi vào storage/logs/laravel.log (kênh single / stack Laravel).
    | CHATBOT_LOG_CHANNEL=chatbot → file riêng storage/logs/chatbot-*.log
    |
    | Xem: php artisan chatbot:log --follow
    |      Get-Content storage\logs\laravel.log -Wait -Tail 30 | Select-String chatbot
    |
    */

    'logging_enabled' => (bool) env('CHATBOT_LOGGING', true),

    // Luôn dùng single (laravel.log) trên server — tránh lỗi khi thiếu kênh chatbot trong logging.php
    'log_channel' => env('CHATBOT_LOG_CHANNEL', 'single'),

];
