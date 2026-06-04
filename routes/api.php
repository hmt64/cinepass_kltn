<?php

use App\Http\Controllers\Api\ChatbotController;
use Illuminate\Support\Facades\Route;

Route::post('/chat', [ChatbotController::class, 'chat'])->name('chatbot.chat');
Route::post('/chat/reset', [ChatbotController::class, 'reset'])->name('chatbot.reset');
