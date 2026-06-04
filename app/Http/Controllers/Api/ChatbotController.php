<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotController extends Controller
{
    public function __construct(
        private ChatbotService $chatbot
    ) {}

    public function chat(Request $request): JsonResponse
    {
        $message   = trim((string) $request->input('message', ''));
        $sessionId = trim((string) $request->input('session_id', ''));
        $userId    = $request->input('user_id') !== null ? (int) $request->input('user_id') : null;

        if ($sessionId === '') {
            $sessionId = $this->resolveSessionId($request);
        }

        try {
            $result = $this->chatbot->handle($message, $sessionId, $userId);

            return response()->json(array_merge($result, [
                'session_id' => $sessionId,
                'intent'     => $result['supervisor']['intent'] ?? '',
                'slots'      => $result['supervisor']['slots'] ?? [],
            ]));
        } catch (Throwable $e) {
            Log::error('chatbot.api_failed', [
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);

            $hint = config('app.debug')
                ? 'Lỗi server: ' . $e->getMessage()
                : 'Hệ thống tạm thời bận. Vui lòng thử lại.';

            return response()->json([
                'mode'     => 'error',
                'response' => $hint,
            ], 500);
        }
    }

    public function reset(Request $request): JsonResponse
    {
        $sessionId = trim((string) $request->input('session_id', ''));
        $userId    = $request->input('user_id') !== null ? (int) $request->input('user_id') : null;

        if ($sessionId === '') {
            $sessionId = $this->resolveSessionId($request);
        }

        try {
            $this->chatbot->resetMemory($sessionId, $userId);

            return response()->json(['ok' => true]);
        } catch (Throwable $e) {
            Log::error('chatbot.reset_failed', ['message' => $e->getMessage()]);

            return response()->json(['ok' => false], 500);
        }
    }

    private function resolveSessionId(Request $request): string
    {
        try {
            $id = (string) $request->session()->getId();
            if ($id !== '') {
                return $id;
            }
        } catch (Throwable) {
            // Route /api thường không bật session — widget vẫn gửi session_id từ localStorage.
        }

        return 'anon_' . uniqid('', true);
    }
}
