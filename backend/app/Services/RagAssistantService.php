<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RagAssistantService
{
    public const HEALTH_CACHE_KEY = 'rag_assistant_ai_health_status';

    public function isEnabled(): bool
    {
        return (bool) config('services.rag_assistant.enabled', true);
    }

    public function getBaseUrl(): string
    {
        $url = rtrim(trim((string) config('services.rag_assistant.base_url', '')), '/');
        if ($url === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            Log::warning('RAG Assistant base URL rejected due to unsupported scheme', ['scheme' => $scheme]);

            return '';
        }

        return $url;
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled() && $this->getBaseUrl() !== '';
    }

    public function maxUploadKb(): int
    {
        return max(1024, min(51200, (int) config('services.rag_assistant.max_upload_kb', 20480)));
    }

    private function client(?int $connectTimeout = null, ?int $timeout = null): PendingRequest
    {
        $request = Http::baseUrl($this->getBaseUrl())
            ->acceptJson()
            ->connectTimeout($connectTimeout ?? (int) config('services.rag_assistant.connect_timeout', 5))
            ->timeout($timeout ?? (int) config('services.rag_assistant.timeout', 45));

        $apiKey = config('services.rag_assistant.api_key');
        if (is_string($apiKey) && $apiKey !== '') {
            $request = $request->withHeaders([
                'X-API-Key' => $apiKey,
            ]);
        }

        return $request;
    }

    private function safeHost(): ?string
    {
        $url = $this->getBaseUrl();
        if ($url === '') {
            return null;
        }
        $parsed = parse_url($url);

        return $parsed['host'] ?? null;
    }

    /**
     * Cached (45s) short-timeout health check to protect Hostinger PHP workers.
     */
    public function health(bool $forceRefresh = false): array
    {
        if (!$this->isEnabled()) {
            return [
                'online' => false,
                'configured' => $this->getBaseUrl() !== '',
                'enabled' => false,
                'status' => 'disabled',
                'host' => $this->safeHost(),
                'message' => 'RAG Assistant is disabled via RAG_ENABLED=false.',
            ];
        }

        if ($this->getBaseUrl() === '') {
            return [
                'online' => false,
                'configured' => false,
                'enabled' => true,
                'status' => 'unconfigured',
                'host' => null,
                'message' => 'RAG_API_URL is not configured yet in backend/.env.',
            ];
        }

        if ($forceRefresh) {
            Cache::forget(self::HEALTH_CACHE_KEY);
        }

        return Cache::remember(self::HEALTH_CACHE_KEY, 45, function () {
            $started = microtime(true);

            try {
                $response = $this->client(3, 5)->get('/api/v1/health');
                $latencyMs = (int) round((microtime(true) - $started) * 1000);

                if (!$response->successful()) {
                    return [
                        'online' => false,
                        'configured' => true,
                        'enabled' => true,
                        'status' => 'error',
                        'http_status' => $response->status(),
                        'latency_ms' => $latencyMs,
                        'host' => $this->safeHost(),
                        'message' => 'RAG service responded with HTTP ' . $response->status(),
                    ];
                }

                $body = $response->json() ?? [];
                $status = strtolower((string) ($body['status'] ?? 'healthy'));
                $ollamaConnected = (bool) ($body['ollama_connected'] ?? false);

                return [
                    'online' => in_array($status, ['healthy', 'ok', 'degraded'], true),
                    'configured' => true,
                    'enabled' => true,
                    'status' => $status,
                    'ollama_connected' => $ollamaConnected,
                    'ollama_model' => $body['ollama_model'] ?? null,
                    'embedding_model_loaded' => (bool) ($body['embedding_model_loaded'] ?? false),
                    'vector_db_chunks' => (int) ($body['vector_db_chunks'] ?? 0),
                    'available_machines' => $body['available_machines'] ?? [],
                    'latency_ms' => $latencyMs,
                    'host' => $this->safeHost(),
                    'message' => $ollamaConnected
                        ? 'RAG Assistant & Ollama LLM are online and ready.'
                        : 'RAG service is reachable, but Ollama LLM is offline/degraded.',
                    'cached_at' => now()->toIso8601String(),
                ];
            } catch (ConnectionException) {
                return [
                    'online' => false,
                    'configured' => true,
                    'enabled' => true,
                    'status' => 'unreachable',
                    'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                    'host' => $this->safeHost(),
                    'message' => 'Could not reach the RAG Assistant service (check Cloudflare Tunnel / server status).',
                ];
            } catch (Throwable $e) {
                Log::warning('RAG Assistant health check failed', ['error' => $e->getMessage()]);

                return [
                    'online' => false,
                    'configured' => true,
                    'enabled' => true,
                    'status' => 'error',
                    'host' => $this->safeHost(),
                    'message' => 'Unexpected error while checking RAG Assistant health.',
                ];
            }
        });
    }

    public function getMachines(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'status' => 503, 'error' => 'RAG Assistant is not configured or disabled.'];
        }

        try {
            $res = $this->client(3, 8)->get('/api/v1/machines');
            if ($res->successful()) {
                return ['ok' => true, 'status' => 200, 'data' => $res->json()];
            }

            return ['ok' => false, 'status' => $res->status(), 'error' => 'Failed to load machines (HTTP ' . $res->status() . ').'];
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 504, 'error' => 'Could not reach RAG service.'];
        } catch (Throwable $e) {
            Log::warning('RAG getMachines failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'status' => 500, 'error' => 'Unexpected error loading machines.'];
        }
    }

    public function getDocuments(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'status' => 503, 'error' => 'RAG Assistant is not configured or disabled.'];
        }

        try {
            $res = $this->client(3, 10)->get('/api/v1/documents');
            if ($res->successful()) {
                return ['ok' => true, 'status' => 200, 'data' => $res->json()];
            }

            return ['ok' => false, 'status' => $res->status(), 'error' => 'Failed to load documents (HTTP ' . $res->status() . ').'];
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 504, 'error' => 'Could not reach RAG service.'];
        } catch (Throwable $e) {
            Log::warning('RAG getDocuments failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'status' => 500, 'error' => 'Unexpected error loading documents.'];
        }
    }

    public function chat(string $message, ?string $machineName = null, array $chatHistory = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'RAG_API_URL is not configured or disabled in backend/.env.',
            ];
        }

        // Sanitize chat history: keep at most last 10 messages with strict role/content shape
        $cleanHistory = [];
        foreach (array_slice($chatHistory, -10) as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $role = in_array($turn['role'] ?? '', ['user', 'assistant'], true) ? $turn['role'] : null;
            $content = isset($turn['content']) ? mb_substr(trim((string) $turn['content']), 0, 4000) : '';
            if ($role && $content !== '') {
                $cleanHistory[] = ['role' => $role, 'content' => $content];
            }
        }

        $payload = [
            'message' => mb_substr(trim($message), 0, 2000),
            'machine_name' => $machineName ? mb_substr(trim($machineName), 0, 150) : null,
            'chat_history' => $cleanHistory,
        ];

        try {
            $res = $this->client()->asJson()->post('/api/v1/chat', $payload);
            if ($res->successful()) {
                return ['ok' => true, 'status' => 200, 'data' => $res->json()];
            }

            $body = $res->json();
            $detail = is_array($body) ? ($body['detail'] ?? null) : null;

            return [
                'ok' => false,
                'status' => $res->status(),
                'error' => $detail ? (string) $detail : ('RAG service returned HTTP ' . $res->status()),
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 504,
                'error' => 'Could not reach the RAG Assistant or Ollama timed out.',
            ];
        } catch (Throwable $e) {
            Log::error('RAG chat failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'status' => 500, 'error' => 'Unexpected error while calling the RAG Assistant.'];
        }
    }

    public function uploadDocument(UploadedFile $file, ?string $machineName = null): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'status' => 503, 'error' => 'RAG Assistant is not configured or disabled.'];
        }

        try {
            $stream = fopen($file->getRealPath(), 'rb');
            if ($stream === false) {
                return ['ok' => false, 'status' => 422, 'error' => 'Could not read uploaded file.'];
            }

            try {
                $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName() ?: 'manual.pdf');
                $req = $this->client(5, 45)->attach('file', $stream, $safeName);
                $data = [];
                if ($machineName && trim($machineName) !== '') {
                    $data['machine_name'] = mb_substr(trim($machineName), 0, 150);
                }
                $res = $req->post('/api/v1/documents/upload', $data);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($res->successful()) {
                return ['ok' => true, 'status' => 200, 'data' => $res->json()];
            }

            $body = $res->json();
            $detail = is_array($body) ? ($body['detail'] ?? null) : null;

            return [
                'ok' => false,
                'status' => $res->status(),
                'error' => $detail ? (string) $detail : ('Document upload failed (HTTP ' . $res->status() . ').'),
            ];
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 504, 'error' => 'Could not reach RAG service during upload.'];
        } catch (Throwable $e) {
            Log::error('RAG upload failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'status' => 500, 'error' => 'Unexpected error uploading document.'];
        }
    }

    public function deleteDocument(string $docId): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'status' => 503, 'error' => 'RAG Assistant is not configured or disabled.'];
        }

        $safeId = preg_replace('/[^a-zA-Z0-9._-]/', '', $docId);
        if ($safeId === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Invalid document ID.'];
        }

        try {
            $res = $this->client(3, 15)->delete('/api/v1/documents/' . rawurlencode($safeId));
            if ($res->successful()) {
                return ['ok' => true, 'status' => 200, 'data' => $res->json()];
            }

            $body = $res->json();
            $detail = is_array($body) ? ($body['detail'] ?? null) : null;

            return [
                'ok' => false,
                'status' => $res->status(),
                'error' => $detail ? (string) $detail : ('Delete failed (HTTP ' . $res->status() . ').'),
            ];
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 504, 'error' => 'Could not reach RAG service.'];
        } catch (Throwable $e) {
            Log::error('RAG delete failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'status' => 500, 'error' => 'Unexpected error deleting document.'];
        }
    }
}
