<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

class RagAssistantService
{
    public const HEALTH_CACHE_KEY = 'rag_assistant_ai_health_status';

    public function isExternalEnabled(): bool
    {
        return (bool) config('services.rag_assistant.enabled', false);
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

    public function isExternalConfigured(): bool
    {
        return $this->isExternalEnabled() && $this->getBaseUrl() !== '';
    }

    public function hasLocalTables(): bool
    {
        try {
            return Schema::hasTable('rag_documents') && Schema::hasTable('rag_chunks');
        } catch (Throwable) {
            return false;
        }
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
     * Health check: tries external Ollama RAG if configured, otherwise reports
     * the built-in zero-limit Hostinger MySQL Knowledge Base as Online.
     */
    public function health(bool $forceRefresh = false): array
    {
        if ($this->isExternalConfigured()) {
            if ($forceRefresh) {
                Cache::forget(self::HEALTH_CACHE_KEY);
            }

            $external = Cache::remember(self::HEALTH_CACHE_KEY, 45, function () {
                $started = microtime(true);
                try {
                    $response = $this->client(3, 5)->get('/api/v1/health');
                    $latencyMs = (int) round((microtime(true) - $started) * 1000);
                    if ($response->successful()) {
                        $body = $response->json() ?? [];
                        $ollamaConnected = (bool) ($body['ollama_connected'] ?? false);

                        return [
                            'online' => true,
                            'mode' => 'external_ollama',
                            'configured' => true,
                            'enabled' => true,
                            'status' => strtolower((string) ($body['status'] ?? 'healthy')),
                            'ollama_connected' => $ollamaConnected,
                            'ollama_model' => $body['ollama_model'] ?? 'qwen3:4b-instruct',
                            'embedding_model_loaded' => (bool) ($body['embedding_model_loaded'] ?? false),
                            'vector_db_chunks' => (int) ($body['vector_db_chunks'] ?? 0),
                            'available_machines' => $body['available_machines'] ?? [],
                            'latency_ms' => $latencyMs,
                            'host' => $this->safeHost(),
                            'message' => $ollamaConnected
                                ? 'External RAG + Ollama LLM are online and ready.'
                                : 'External RAG reachable; Ollama is offline.',
                        ];
                    }
                } catch (Throwable) {
                    // Fall through to local MySQL KB
                }

                return null;
            });

            if (is_array($external)) {
                return $external;
            }
        }

        // Built-in Hostinger Unlimited MySQL Mode (0 EGP, 24/7, Zero Limits)
        $localReady = $this->hasLocalTables();
        $chunks = $localReady ? (int) DB::table('rag_chunks')->count() : 0;
        $machines = $localReady
            ? DB::table('rag_documents')->whereNotNull('machine_name')->where('machine_name', '!=', '')->distinct()->orderBy('machine_name')->pluck('machine_name')->all()
            : [];

        return [
            'online' => $localReady,
            'mode' => 'local_mysql',
            'configured' => $localReady,
            'enabled' => true,
            'status' => $localReady ? 'healthy' : 'migration_needed',
            'ollama_connected' => $localReady,
            'ollama_model' => 'Built-in MySQL Search (Zero-Limit)',
            'embedding_model_loaded' => $localReady,
            'vector_db_chunks' => $chunks,
            'available_machines' => $machines,
            'latency_ms' => 1,
            'host' => 'Hostinger MySQL',
            'message' => $localReady
                ? 'Built-in MySQL Knowledge Base is active (24/7 · Free · Zero Quotas).'
                : 'Run `php artisan migrate --force` to initialize the built-in RAG tables.',
        ];
    }

    public function getMachines(): array
    {
        if ($this->isExternalConfigured()) {
            try {
                $res = $this->client(3, 6)->get('/api/v1/machines');
                if ($res->successful()) {
                    return ['ok' => true, 'status' => 200, 'data' => $res->json()];
                }
            } catch (Throwable) {
                // Fallback to local
            }
        }

        if (!$this->hasLocalTables()) {
            return ['ok' => true, 'status' => 200, 'data' => ['machines' => []]];
        }

        $machines = DB::table('rag_documents')
            ->whereNotNull('machine_name')
            ->where('machine_name', '!=', '')
            ->distinct()
            ->orderBy('machine_name')
            ->pluck('machine_name')
            ->values()
            ->all();

        return ['ok' => true, 'status' => 200, 'data' => ['machines' => $machines]];
    }

    public function getDocuments(): array
    {
        if ($this->isExternalConfigured()) {
            try {
                $res = $this->client(3, 8)->get('/api/v1/documents');
                if ($res->successful()) {
                    return ['ok' => true, 'status' => 200, 'data' => $res->json()];
                }
            } catch (Throwable) {
                // Fallback to local
            }
        }

        if (!$this->hasLocalTables()) {
            return ['ok' => true, 'status' => 200, 'data' => ['documents' => []]];
        }

        $docs = DB::table('rag_documents')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($d) => [
                'doc_id' => $d->doc_id,
                'filename' => $d->filename,
                'machine_name' => $d->machine_name,
                'chunk_count' => (int) $d->chunk_count,
                'file_size' => (int) $d->file_size,
                'created_at' => $d->created_at,
            ])
            ->values()
            ->all();

        return ['ok' => true, 'status' => 200, 'data' => ['documents' => $docs]];
    }

    public function getProviders(): array
    {
        $geminiConfigured = trim((string) config('services.rag_assistant.gemini_api_key', '')) !== '';
        $groqConfigured = trim((string) config('services.rag_assistant.groq_api_key', '')) !== '';

        return [
            [
                'id' => 'gemini',
                'label' => 'Google Gemini (' . config('services.rag_assistant.gemini_model', 'gemini-2.5-flash') . ')',
                'configured' => $geminiConfigured,
            ],
            [
                'id' => 'groq',
                'label' => 'Groq (' . config('services.rag_assistant.groq_model', 'llama-3.3-70b-versatile') . ')',
                'configured' => $groqConfigured,
            ],
            [
                'id' => 'local_mysql',
                'label' => 'MySQL Search (Zero-Limit)',
                'configured' => $this->hasLocalTables(),
            ],
        ];
    }

    public function chat(string $message, ?string $machineName = null, array $chatHistory = [], ?string $provider = null): array
    {
        $cleanMessage = mb_substr(trim($message), 0, 2000);
        $cleanMachine = $machineName ? mb_substr(trim($machineName), 0, 150) : null;
        $selectedProvider = strtolower(trim((string) ($provider ?: 'auto')));

        // 1) Try external Ollama RAG if explicitly requested or configured as default
        if ($selectedProvider === 'external_ollama' || ($selectedProvider === 'auto' && $this->isExternalConfigured())) {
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

            try {
                $res = $this->client()->asJson()->post('/api/v1/chat', [
                    'message' => $cleanMessage,
                    'machine_name' => $cleanMachine,
                    'chat_history' => $cleanHistory,
                ]);
                if ($res->successful()) {
                    return ['ok' => true, 'status' => 200, 'data' => $res->json(), 'mode' => 'external_ollama', 'provider_used' => 'external_ollama', 'quota_exceeded' => false];
                }
            } catch (ConnectionException|Throwable) {
                // Fall through to MySQL RAG + free LLM providers
            }
        }

        // 2) Retrieve matching manual passages from Hostinger MySQL (zero cost, zero limits)
        $localResult = $this->searchLocalKnowledgeBase($cleanMessage, $cleanMachine);
        $localData = $localResult['data'] ?? [];
        $sources = $localData['sources'] ?? [];
        $isArabic = ($localData['detected_language'] ?? 'ar') === 'ar';
        $hasContext = !empty($sources) && empty($localData['is_fallback']);

        // If user explicitly picked pure MySQL Search, return immediately
        if ($selectedProvider === 'local_mysql') {
            $localResult['provider_used'] = 'local_mysql';
            $localResult['quota_exceeded'] = false;

            return $localResult;
        }

        // Resolve which LLM provider to call
        $geminiKey = trim((string) config('services.rag_assistant.gemini_api_key', ''));
        $groqKey = trim((string) config('services.rag_assistant.groq_api_key', ''));

        $target = $selectedProvider;
        if ($target === 'auto') {
            if ($geminiKey !== '') {
                $target = 'gemini';
            } elseif ($groqKey !== '') {
                $target = 'groq';
            } else {
                $localResult['provider_used'] = 'local_mysql';
                $localResult['quota_exceeded'] = false;

                return $localResult;
            }
        }

        $contextBlock = $hasContext ? (string) ($localResult['llm_context'] ?? $localData['answer'] ?? '') : '';
        $systemPrompt = $isArabic
            ? "أنت مساعد فني ذكي لمصنع بيوتي إيطالي لمستحضرات التجميل. أجب باللغة العربية بوضوح واختصار. اعتمد على مقاطع الكتالوج المرفقة أدناه إن وُجدت، ولا تخترع أرقاماً أو أعطالاً غير موجودة في المرجع."
            : "You are a technical assistant for Beauty Italy Cosmetics Factory. Answer concisely in English. Rely strictly on the attached manual excerpts when provided and do not invent specs or fault codes.";

        $userPrompt = $hasContext
            ? "Context from factory manuals:\n{$contextBlock}\n\nQuestion: {$cleanMessage}"
            : $cleanMessage;

        if ($target === 'gemini') {
            if ($geminiKey === '') {
                return [
                    'ok' => true,
                    'status' => 200,
                    'provider_used' => 'local_mysql',
                    'quota_exceeded' => false,
                    'notice' => $isArabic ? 'مفتاح GEMINI_API_KEY غير مضاف في backend/.env — تم عرض نتيجة بحث MySQL.' : 'GEMINI_API_KEY is not configured in backend/.env — showing MySQL search results.',
                    'data' => $localData,
                ];
            }

            $llm = $this->callGemini($geminiKey, $systemPrompt, $userPrompt, $isArabic);
            if ($llm['ok']) {
                return [
                    'ok' => true,
                    'status' => 200,
                    'provider_used' => 'gemini',
                    'quota_exceeded' => false,
                    'data' => [
                        'answer' => $llm['text'],
                        'detected_language' => $isArabic ? 'ar' : 'en',
                        'is_fallback' => !$hasContext,
                        'sources' => $sources,
                    ],
                ];
            }

            // In Auto mode, seamlessly fail over to Groq before showing raw MySQL excerpts
            if ($selectedProvider === 'auto' && $groqKey !== '') {
                $fallbackLlm = $this->callGroq($groqKey, $systemPrompt, $userPrompt, $isArabic);
                if ($fallbackLlm['ok']) {
                    return [
                        'ok' => true,
                        'status' => 200,
                        'provider_used' => 'groq',
                        'quota_exceeded' => false,
                        'notice' => $isArabic
                            ? 'Gemini مشغول حالياً — تم الرد تلقائياً عبر Groq.'
                            : 'Gemini was temporarily busy — answered automatically via Groq.',
                        'data' => [
                            'answer' => $fallbackLlm['text'],
                            'detected_language' => $isArabic ? 'ar' : 'en',
                            'is_fallback' => !$hasContext,
                            'sources' => $sources,
                        ],
                    ];
                }
            }

            return [
                'ok' => true,
                'status' => 200,
                'provider_used' => 'local_mysql',
                'quota_exceeded' => (bool) ($llm['quota_exceeded'] ?? false),
                'failed_provider' => 'gemini',
                'notice' => $llm['error'],
                'data' => $localData,
            ];
        }

        if ($target === 'groq') {
            if ($groqKey === '') {
                return [
                    'ok' => true,
                    'status' => 200,
                    'provider_used' => 'local_mysql',
                    'quota_exceeded' => false,
                    'notice' => $isArabic ? 'مفتاح GROQ_API_KEY غير مضاف في backend/.env — تم عرض نتيجة بحث MySQL.' : 'GROQ_API_KEY is not configured in backend/.env — showing MySQL search results.',
                    'data' => $localData,
                ];
            }

            $llm = $this->callGroq($groqKey, $systemPrompt, $userPrompt, $isArabic);
            if ($llm['ok']) {
                return [
                    'ok' => true,
                    'status' => 200,
                    'provider_used' => 'groq',
                    'quota_exceeded' => false,
                    'data' => [
                        'answer' => $llm['text'],
                        'detected_language' => $isArabic ? 'ar' : 'en',
                        'is_fallback' => !$hasContext,
                        'sources' => $sources,
                    ],
                ];
            }

            return [
                'ok' => true,
                'status' => 200,
                'provider_used' => 'local_mysql',
                'quota_exceeded' => (bool) ($llm['quota_exceeded'] ?? false),
                'failed_provider' => 'groq',
                'notice' => $llm['error'],
                'data' => $localData,
            ];
        }

        $localResult['provider_used'] = 'local_mysql';
        $localResult['quota_exceeded'] = false;

        return $localResult;
    }

    private function callGemini(string $apiKey, string $systemPrompt, string $userPrompt, bool $isArabic): array
    {
        $cachedModel = Cache::get('rag_gemini_active_model');
        $configured = trim((string) config('services.rag_assistant.gemini_model', 'gemini-2.5-flash'));
        $candidates = array_values(array_unique(array_filter([
            is_string($cachedModel) ? $cachedModel : null,
            $configured,
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
            'gemini-2.0-flash',
            'gemini-flash-latest',
        ])));

        $lastError = null;
        $lastStatus = 0;

        $attempt = function (string $model) use ($apiKey, $systemPrompt, $userPrompt, $isArabic) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . rawurlencode($apiKey);
            $res = Http::acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(25)
                ->post($url, [
                    'system_instruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2,
                    ],
                ]);

            if ($res->status() === 429) {
                return [
                    'done' => true,
                    'ok' => false,
                    'quota_exceeded' => true,
                    'error' => $isArabic
                        ? '⚠ الليميت المجاني لـ Google Gemini خلص النهارده — اختار Groq أو MySQL Search من القائمة فوق!'
                        : '⚠ Google Gemini free quota exceeded — switch to Groq or MySQL Search above!',
                ];
            }

            // Auto-try next fallback model on 404 (not found) or 503 (temporary high demand)
            if ($res->status() === 404 || $res->status() === 503) {
                return [
                    'done' => false,
                    'status' => $res->status(),
                    'error' => (string) data_get($res->json(), 'error.message', 'Model unavailable'),
                ];
            }

            if (!$res->successful()) {
                $msg = (string) data_get($res->json(), 'error.message', '');

                return [
                    'done' => true,
                    'ok' => false,
                    'quota_exceeded' => false,
                    'error' => $isArabic
                        ? "تعذر الاتصال بـ Gemini (HTTP {$res->status()})" . ($msg ? ": {$msg}" : '') . ' — تم عرض نتيجة بحث MySQL.'
                        : "Gemini request failed (HTTP {$res->status()})" . ($msg ? ": {$msg}" : '') . ' — showing MySQL search results.',
                ];
            }

            $text = trim((string) data_get($res->json(), 'candidates.0.content.parts.0.text', ''));
            if ($text === '') {
                return [
                    'done' => true,
                    'ok' => false,
                    'quota_exceeded' => false,
                    'error' => $isArabic ? 'لم يرجع Gemini نصاً — تم عرض نتيجة بحث MySQL.' : 'Gemini returned an empty response — showing MySQL search results.',
                ];
            }

            Cache::put('rag_gemini_active_model', $model, now()->addHours(6));

            return ['done' => true, 'ok' => true, 'text' => $text];
        };

        try {
            foreach ($candidates as $model) {
                $out = $attempt($model);
                if (!empty($out['done'])) {
                    return $out;
                }
                $lastStatus = $out['status'] ?? 404;
                $lastError = $out['error'] ?? 'Model not found';
            }

            // Auto-discover a live generateContent model directly from Google ListModels
            $listRes = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->get('https://generativelanguage.googleapis.com/v1beta/models?key=' . rawurlencode($apiKey));

            if ($listRes->successful()) {
                $models = $listRes->json('models') ?? [];
                $available = [];
                foreach ($models as $m) {
                    $methods = $m['supportedGenerationMethods'] ?? [];
                    $fullName = (string) ($m['name'] ?? '');
                    if (in_array('generateContent', $methods, true) && str_starts_with($fullName, 'models/gemini')) {
                        $short = substr($fullName, 7);
                        if (!in_array($short, $candidates, true)) {
                            $available[] = $short;
                        }
                    }
                }
                // Prefer flash models for speed & free tier
                usort($available, function ($a, $b) {
                    $sa = str_contains($a, 'flash') ? 0 : 1;
                    $sb = str_contains($b, 'flash') ? 0 : 1;

                    return $sa <=> $sb;
                });

                foreach (array_slice($available, 0, 3) as $model) {
                    $out = $attempt($model);
                    if (!empty($out['done'])) {
                        return $out;
                    }
                    $lastStatus = $out['status'] ?? 404;
                    $lastError = $out['error'] ?? 'Model not found';
                }
            }
        } catch (Throwable) {
            return [
                'ok' => false,
                'quota_exceeded' => false,
                'error' => $isArabic ? 'انتهت مهلة الاتصال بـ Gemini — تم عرض نتيجة بحث MySQL.' : 'Gemini request timed out — showing MySQL search results.',
            ];
        }

        return [
            'ok' => false,
            'quota_exceeded' => false,
            'error' => $isArabic
                ? "موديل Gemini غير متاح (HTTP {$lastStatus}): {$lastError} — اختار Groq أو عدّل GEMINI_MODEL."
                : "Gemini model unavailable (HTTP {$lastStatus}): {$lastError} — switch to Groq or update GEMINI_MODEL.",
        ];
    }

    private function callGroq(string $apiKey, string $systemPrompt, string $userPrompt, bool $isArabic): array
    {
        $cachedModel = Cache::get('rag_groq_active_model');
        $configured = trim((string) config('services.rag_assistant.groq_model', 'llama-3.3-70b-versatile'));
        $candidates = array_values(array_unique(array_filter([
            is_string($cachedModel) ? $cachedModel : null,
            $configured,
            'llama-3.3-70b-versatile',
            'llama-3.1-8b-instant',
            'openai/gpt-oss-120b',
            'qwen/qwen3-32b',
        ])));

        $lastStatus = 0;
        $lastError = '';

        $attempt = function (string $model) use ($apiKey, $systemPrompt, $userPrompt, $isArabic) {
            $res = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(25)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            if ($res->status() === 429) {
                return [
                    'done' => true,
                    'ok' => false,
                    'quota_exceeded' => true,
                    'error' => $isArabic
                        ? '⚠ الليميت المجاني لـ Groq خلص النهارده — اختار Google Gemini أو MySQL Search من القائمة فوق!'
                        : '⚠ Groq free quota exceeded — switch to Google Gemini or MySQL Search above!',
                ];
            }

            // Auto-try next fallback model on 404 (not found) or 503 (temporary high demand)
            if ($res->status() === 404 || $res->status() === 503) {
                return [
                    'done' => false,
                    'status' => $res->status(),
                    'error' => (string) data_get($res->json(), 'error.message', 'Model unavailable'),
                ];
            }

            if (!$res->successful()) {
                $msg = (string) data_get($res->json(), 'error.message', '');

                return [
                    'done' => true,
                    'ok' => false,
                    'quota_exceeded' => false,
                    'error' => $isArabic
                        ? "تعذر الاتصال بـ Groq (HTTP {$res->status()})" . ($msg ? ": {$msg}" : '') . ' — تم عرض نتيجة بحث MySQL.'
                        : "Groq request failed (HTTP {$res->status()})" . ($msg ? ": {$msg}" : '') . ' — showing MySQL search results.',
                ];
            }

            $text = trim((string) data_get($res->json(), 'choices.0.message.content', ''));
            if ($text === '') {
                return [
                    'done' => true,
                    'ok' => false,
                    'quota_exceeded' => false,
                    'error' => $isArabic ? 'لم يرجع Groq نصاً — تم عرض نتيجة بحث MySQL.' : 'Groq returned an empty response — showing MySQL search results.',
                ];
            }

            Cache::put('rag_groq_active_model', $model, now()->addHours(6));

            return ['done' => true, 'ok' => true, 'text' => $text];
        };

        try {
            foreach ($candidates as $model) {
                $out = $attempt($model);
                if (!empty($out['done'])) {
                    return $out;
                }
                $lastStatus = $out['status'] ?? 404;
                $lastError = $out['error'] ?? 'Model not found';
            }

            // Auto-discover a live chat model directly from Groq /models API
            $listRes = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->get('https://api.groq.com/openai/v1/models');

            if ($listRes->successful()) {
                $models = $listRes->json('data') ?? [];
                $available = [];
                foreach ($models as $m) {
                    $id = (string) ($m['id'] ?? '');
                    if ($id !== '' && !str_contains($id, 'whisper') && !str_contains($id, 'guard') && !str_contains($id, 'tts') && !in_array($id, $candidates, true)) {
                        $available[] = $id;
                    }
                }
                foreach (array_slice($available, 0, 3) as $model) {
                    $out = $attempt($model);
                    if (!empty($out['done'])) {
                        return $out;
                    }
                    $lastStatus = $out['status'] ?? 404;
                    $lastError = $out['error'] ?? 'Model not found';
                }
            }
        } catch (Throwable) {
            return [
                'ok' => false,
                'quota_exceeded' => false,
                'error' => $isArabic ? 'انتهت مهلة الاتصال بـ Groq — تم عرض نتيجة بحث MySQL.' : 'Groq request timed out — showing MySQL search results.',
            ];
        }

        return [
            'ok' => false,
            'quota_exceeded' => false,
            'error' => $isArabic
                ? "موديل Groq غير متاح (HTTP {$lastStatus}): {$lastError} — اختار Google Gemini أو عدّل GROQ_MODEL."
                : "Groq model unavailable (HTTP {$lastStatus}): {$lastError} — switch to Google Gemini or update GROQ_MODEL.",
        ];
    }

    private function searchLocalKnowledgeBase(string $question, ?string $machineName = null): array
    {
        $isArabic = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $question);

        if (!$this->hasLocalTables()) {
            return [
                'ok' => true,
                'status' => 200,
                'mode' => 'local_mysql',
                'data' => [
                    'answer' => $isArabic
                        ? 'جداول قاعدة المعرفة غير مفعلة بعد. شغّل الأمر: php artisan migrate --force'
                        : 'Knowledge base tables are not initialized yet. Run: php artisan migrate --force',
                    'detected_language' => $isArabic ? 'ar' : 'en',
                    'is_fallback' => true,
                    'sources' => [],
                ],
            ];
        }

        $totalDocs = DB::table('rag_documents')->count();
        if ($totalDocs === 0) {
            return [
                'ok' => true,
                'status' => 200,
                'mode' => 'local_mysql',
                'data' => [
                    'answer' => $isArabic
                        ? 'لا توجد كتالوجات مرفوعة بعد. ارفع ملف PDF / DOCX / TXT / CSV للماكينة من قسم "الكتالوجات وقاعدة المعرفة" وسأجيبك منه فوراً بدون أي حدود!'
                        : 'No manuals uploaded yet. Upload a PDF / DOCX / TXT / CSV manual on the right and I will answer from it instantly with zero limits!',
                    'detected_language' => $isArabic ? 'ar' : 'en',
                    'is_fallback' => true,
                    'sources' => [],
                ],
            ];
        }

        // Extract meaningful search tokens (Arabic & English)
        $tokens = $this->extractKeywords($question);

        $query = DB::table('rag_chunks')
            ->join('rag_documents', 'rag_chunks.rag_document_id', '=', 'rag_documents.id')
            ->select(
                'rag_chunks.id',
                'rag_chunks.content',
                'rag_chunks.page_number',
                'rag_documents.doc_id',
                'rag_documents.filename',
                'rag_documents.machine_name'
            );

        if ($machineName) {
            $query->where('rag_documents.machine_name', $machineName);
        }

        if (!empty($tokens)) {
            $query->where(function ($q) use ($tokens) {
                foreach ($tokens as $tok) {
                    $q->orWhere('rag_chunks.content', 'like', '%' . $tok . '%');
                }
            });
        }

        $candidates = $query->limit(60)->get();

        if ($candidates->isEmpty()) {
            return [
                'ok' => true,
                'status' => 200,
                'mode' => 'local_mysql',
                'data' => [
                    'answer' => $isArabic
                        ? 'لم أجد نتيجة مطابقة لهذا السؤال في الكتالوجات المرفوعة حالياً. جرّب استخدام كلمات مفتاحية أو كود العطل (مثل E04) أو اختر "كل الماكينات".'
                        : 'No matching passage found in the uploaded manuals. Try using specific keywords or error codes (e.g. E04) or select "All Machines".',
                    'detected_language' => $isArabic ? 'ar' : 'en',
                    'is_fallback' => true,
                    'sources' => [],
                ],
            ];
        }

        // Score candidates by keyword frequency & exact phrase boost
        $lowerQuestion = mb_strtolower($question);
        $scored = [];
        foreach ($candidates as $row) {
            $lowerContent = mb_strtolower($row->content);
            $score = 0;
            if (mb_strlen($lowerQuestion) >= 4 && mb_strpos($lowerContent, $lowerQuestion) !== false) {
                $score += 10;
            }
            foreach ($tokens as $tok) {
                $hits = mb_substr_count($lowerContent, $tok);
                $score += min($hits, 5) * (mb_strlen($tok) >= 4 ? 3 : 1);
            }
            $scored[] = ['score' => $score, 'row' => $row];
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        $top = array_slice($scored, 0, 5);

        $answerParts = [];
        $llmContextParts = [];
        $sources = [];
        $seenSources = [];
        $header = $isArabic
            ? "وجدت هذه الفقرات المطابقة من كتالوجات المصنع:\n"
            : "Here are the most relevant passages from your factory manuals:\n";
        $answerParts[] = $header;

        foreach ($top as $idx => $item) {
            $row = $item['row'];
            $fullText = trim($row->content);
            $snippet = mb_substr($fullText, 0, 900);
            if (mb_strlen($fullText) > 900) {
                $snippet .= '…';
            }
            $num = $idx + 1;
            $pageLabel = $row->page_number ? ($isArabic ? " (صفحة {$row->page_number})" : " (p. {$row->page_number})") : '';
            $answerParts[] = "[{$num}] {$row->filename}{$pageLabel}:\n{$snippet}";
            $llmContextParts[] = "[{$num}] {$row->filename}{$pageLabel}:\n{$fullText}";

            $dedupKey = $row->filename . '|' . ($row->page_number ?? '');
            if (!isset($seenSources[$dedupKey])) {
                $seenSources[$dedupKey] = true;
                $sources[] = [
                    'doc_id' => $row->doc_id ?? null,
                    'source_file' => $row->filename,
                    'page_numbers' => $row->page_number ? [(int) $row->page_number] : [],
                ];
            }
        }

        return [
            'ok' => true,
            'status' => 200,
            'mode' => 'local_mysql',
            'llm_context' => implode("\n\n", $llmContextParts),
            'data' => [
                'answer' => implode("\n\n", $answerParts),
                'detected_language' => $isArabic ? 'ar' : 'en',
                'is_fallback' => false,
                'sources' => $sources,
            ],
        ];
    }

    private function extractKeywords(string $text): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}_-]+/u', ' ', mb_strtolower($text));
        $parts = preg_split('/\s+/u', trim((string) $clean)) ?: [];
        $stopWords = [
            'what', 'is', 'the', 'of', 'in', 'to', 'for', 'and', 'or', 'how', 'can', 'a', 'an', 'on', 'at', 'with', 'from', 'by', 'are', 'be',
            'ما', 'هي', 'هو', 'في', 'من', 'على', 'إلى', 'الى', 'عن', 'مع', 'او', 'أو', 'و', 'يا', 'كيف', 'يمكن', 'هل', 'ماذا', 'متى', 'اين', 'أين',
        ];
        $tokens = [];
        foreach ($parts as $p) {
            if (mb_strlen($p) < 2 || in_array($p, $stopWords, true)) {
                continue;
            }
            $tokens[] = $p;
        }

        return array_slice(array_values(array_unique($tokens)), 0, 12);
    }

    public function uploadDocument(UploadedFile $file, ?string $machineName = null, ?string $uploadedBy = null, ?UploadedFile $originalFile = null): array
    {
        // Forward to external RAG if configured and reachable
        if ($this->isExternalConfigured()) {
            try {
                $stream = fopen($file->getRealPath(), 'rb');
                if ($stream !== false) {
                    try {
                        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName() ?: 'manual.pdf');
                        $req = $this->client(5, 45)->attach('file', $stream, $safeName);
                        $data = $machineName ? ['machine_name' => mb_substr(trim($machineName), 0, 150)] : [];
                        $res = $req->post('/api/v1/documents/upload', $data);
                        if ($res->successful()) {
                            return ['ok' => true, 'status' => 200, 'data' => $res->json(), 'mode' => 'external_ollama'];
                        }
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
            } catch (Throwable) {
                // Fall back to local MySQL indexing
            }
        }

        if (!$this->hasLocalTables()) {
            return ['ok' => false, 'status' => 500, 'error' => 'RAG tables not migrated yet. Run: php artisan migrate --force'];
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $textPages = $this->extractTextFromFile($file->getRealPath(), $ext);

        if (empty($textPages)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Could not extract readable text from this file. For best accuracy on Hostinger Shared Hosting, upload text-based .TXT, .MD, .CSV, .DOCX, or searchable .PDF manuals.',
            ];
        }

        $docId = 'doc_' . Str::lower(Str::random(12));
        $chunks = [];
        $chunkIndex = 0;

        foreach ($textPages as $pageNum => $pageText) {
            $normalized = trim(preg_replace('/\r\n|\r/', "\n", $pageText));
            if ($normalized === '') {
                continue;
            }
            foreach ($this->chunkText($normalized, 900, 150) as $piece) {
                $chunks[] = [
                    'page_number' => is_int($pageNum) ? $pageNum : null,
                    'chunk_index' => $chunkIndex++,
                    'content' => $piece,
                ];
            }
        }

        if (empty($chunks)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Uploaded file appears to be empty after text extraction.'];
        }

        $fileToArchive = $originalFile ?? $file;
        $archiveExt = strtolower($fileToArchive->getClientOriginalExtension() ?: $ext);
        $cleanFilename = mb_substr($fileToArchive->getClientOriginalName() ?: ($file->getClientOriginalName() ?: ('manual.' . $archiveExt)), 0, 255);
        $cleanMachine = $machineName && trim($machineName) !== '' ? mb_substr(trim($machineName), 0, 150) : null;

        DB::transaction(function () use ($docId, $cleanFilename, $cleanMachine, $chunks, $fileToArchive, $archiveExt, $uploadedBy) {
            $ragDocId = DB::table('rag_documents')->insertGetId([
                'doc_id' => $docId,
                'filename' => $cleanFilename,
                'machine_name' => $cleanMachine,
                'chunk_count' => count($chunks),
                'file_size' => (int) $fileToArchive->getSize(),
                'extension' => mb_substr($archiveExt, 0, 16),
                'uploaded_by' => $uploadedBy ? mb_substr($uploadedBy, 0, 120) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $insertRows = [];
            foreach ($chunks as $c) {
                $insertRows[] = [
                    'rag_document_id' => $ragDocId,
                    'machine_name' => $cleanMachine,
                    'page_number' => $c['page_number'],
                    'chunk_index' => $c['chunk_index'],
                    'content' => $c['content'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (count($insertRows) >= 100) {
                    DB::table('rag_chunks')->insert($insertRows);
                    $insertRows = [];
                }
            }
            if (!empty($insertRows)) {
                DB::table('rag_chunks')->insert($insertRows);
            }
        });

        // Archive original file privately in storage/app/rag_manuals so authenticated users can open cited pages
        try {
            $dir = storage_path('app/rag_manuals');
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $safeArchiveExt = preg_replace('/[^a-z0-9]/i', '', $archiveExt) ?: 'txt';
            $fileToArchive->move($dir, "{$docId}.{$safeArchiveExt}");
        } catch (Throwable $e) {
            Log::warning('Could not archive RAG manual file', ['doc_id' => $docId, 'error' => $e->getMessage()]);
        }

        return [
            'ok' => true,
            'status' => 200,
            'mode' => 'local_mysql',
            'data' => [
                'doc_id' => $docId,
                'filename' => $cleanFilename,
                'machine_name' => $cleanMachine,
                'chunk_count' => count($chunks),
                'message' => 'Indexed directly in Hostinger MySQL (zero external quotas).',
            ],
        ];
    }

    public function getArchivedFilePath(string $docId): ?array
    {
        $safeId = preg_replace('/[^a-zA-Z0-9._-]/', '', $docId);
        if ($safeId === '' || !$this->hasLocalTables()) {
            return null;
        }
        $doc = DB::table('rag_documents')->where('doc_id', $safeId)->first();
        if (!$doc) {
            return null;
        }
        $matches = glob(storage_path("app/rag_manuals/{$safeId}.*")) ?: [];
        if (empty($matches) || !is_file($matches[0])) {
            return null;
        }
        $ext = strtolower(pathinfo($matches[0], PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'txt', 'md', 'csv' => 'text/plain; charset=utf-8',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            default => 'application/octet-stream',
        };

        return [
            'path' => $matches[0],
            'filename' => $doc->filename,
            'mime' => $mime,
            'extension' => $ext,
        ];
    }

    public function deleteDocument(string $docId): array
    {
        $safeId = preg_replace('/[^a-zA-Z0-9._-]/', '', $docId);
        if ($safeId === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Invalid document ID.'];
        }

        if ($this->hasLocalTables()) {
            $deleted = DB::table('rag_documents')->where('doc_id', $safeId)->delete();
            if ($deleted > 0) {
                foreach (glob(storage_path("app/rag_manuals/{$safeId}.*")) ?: [] as $f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }

                return ['ok' => true, 'status' => 200, 'data' => ['deleted' => true, 'doc_id' => $safeId]];
            }
        }

        if ($this->isExternalConfigured()) {
            try {
                $res = $this->client(3, 15)->delete('/api/v1/documents/' . rawurlencode($safeId));
                if ($res->successful()) {
                    return ['ok' => true, 'status' => 200, 'data' => $res->json()];
                }
            } catch (Throwable) {
                // Fall through
            }
        }

        return ['ok' => false, 'status' => 404, 'error' => 'Document not found.'];
    }

    /**
     * Extract text natively in PHP (no shell_exec, no external binaries needed on Hostinger).
     * Supports: .txt, .md, .csv, .docx, and basic text-stream .pdf.
     */
    private function extractTextFromFile(string $path, string $ext): array
    {
        if (in_array($ext, ['txt', 'md', 'csv'], true)) {
            $raw = @file_get_contents($path);
            if ($raw === false || trim($raw) === '') {
                return [];
            }

            // Preserve real page numbers when manuals contain "[Page X]" markers
            if (preg_match_all('/\[Page\s+(\d+)\]/i', $raw, $markers, PREG_OFFSET_CAPTURE) && count($markers[0]) > 0) {
                $pages = [];
                $total = count($markers[0]);
                for ($i = 0; $i < $total; $i++) {
                    $pageNum = (int) $markers[1][$i][0];
                    $startPos = $markers[0][$i][1] + strlen($markers[0][$i][0]);
                    $endPos = ($i + 1 < $total) ? $markers[0][$i + 1][1] : strlen($raw);
                    $pageText = trim(substr($raw, $startPos, $endPos - $startPos));
                    if ($pageText !== '') {
                        $pages[$pageNum] = isset($pages[$pageNum]) ? ($pages[$pageNum] . "\n" . $pageText) : $pageText;
                    }
                }
                if (!empty($pages)) {
                    return $pages;
                }
            }

            return [1 => $raw];
        }

        if ($ext === 'docx' && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($path) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml !== false) {
                    $xml = str_replace(['</w:p>', '</w:tr>', '<w:br/>'], ["\n", "\n", "\n"], $xml);
                    $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    if (trim($text) !== '') {
                        return [1 => $text];
                    }
                }
            }

            return [];
        }

        if ($ext === 'pdf') {
            $raw = @file_get_contents($path);
            if ($raw === false) {
                return [];
            }
            $extracted = [];
            if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $streams)) {
                foreach ($streams[1] as $s) {
                    $decoded = @gzuncompress($s);
                    $data = $decoded !== false ? $decoded : $s;
                    if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)\s*Tj/s', $data, $matches)) {
                        foreach ($matches[1] as $m) {
                            $m = stripcslashes($m);
                            if (trim($m) !== '') {
                                $extracted[] = $m;
                            }
                        }
                    }
                    if (preg_match_all('/\[(.*?)\]\s*TJ/s', $data, $arrMatches)) {
                        foreach ($arrMatches[1] as $arr) {
                            if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)/s', $arr, $inner)) {
                                $line = implode('', array_map('stripcslashes', $inner[1]));
                                if (trim($line) !== '') {
                                    $extracted[] = $line;
                                }
                            }
                        }
                    }
                }
            }
            $joined = trim(implode("\n", $extracted));
            if ($joined !== '') {
                return [1 => $joined];
            }
        }

        return [];
    }

    private function chunkText(string $text, int $chunkSize = 900, int $overlap = 150): array
    {
        $length = mb_strlen($text);
        if ($length <= $chunkSize) {
            return [$text];
        }

        $chunks = [];
        $offset = 0;
        $maxChunks = 500;
        while ($offset < $length && count($chunks) < $maxChunks) {
            $slice = mb_substr($text, $offset, $chunkSize);
            $chunks[] = trim($slice);
            $offset += max(1, $chunkSize - $overlap);
        }

        return array_values(array_filter($chunks, fn ($c) => $c !== ''));
    }
}
