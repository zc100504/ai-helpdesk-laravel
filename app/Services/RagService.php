<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RagService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = env('RAG_SERVICE_URL', 'http://127.0.0.1:8000');
    }

    public function query(string $message, string $sessionId, int $attempt = 1, array $conversationHistory = []): array
    {
        try {
            $response = Http::timeout(30)->post("{$this->baseUrl}/query", [
                'message'              => $message,
                'session_id'           => $sessionId,
                'attempt'              => $attempt,
                'conversation_history' => $conversationHistory,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'answer'         => 'Maaf, sistem sedang bermasalah. Sila cuba lagi.',
                'confidence'     => 0,
                'suggest_ticket' => false,
                'clarification'  => null,
                'attempt'        => $attempt,
                'sources'        => [],
            ];
        } catch (\Exception $e) {
            return [
                'answer'         => 'Tidak dapat menghubungi perkhidmatan AI. Sila pastikan perkhidmatan berjalan.',
                'confidence'     => 0,
                'suggest_ticket' => false,
                'clarification'  => null,
                'attempt'        => $attempt,
                'sources'        => [],
            ];
        }
    }
}