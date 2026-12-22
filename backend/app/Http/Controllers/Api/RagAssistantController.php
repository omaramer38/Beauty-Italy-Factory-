<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\RagAssistantService;
use Illuminate\Http\Request;

class RagAssistantController extends Controller
{
    public function __construct(private readonly RagAssistantService $ragService)
    {
    }

    public function status(Request $request)
    {
        $forceRefresh = $request->boolean('refresh', false);
        $health = $this->ragService->health($forceRefresh);

        return response()->json([
            'service' => 'Cosmetics Factory RAG Assistant',
            'max_upload_kb' => $this->ragService->maxUploadKb(),
            'providers' => $this->ragService->getProviders(),
            'health' => $health,
        ]);
    }

    public function machines()
    {
        $res = $this->ragService->getMachines();
        if (!$res['ok']) {
            return response()->json(['message' => $res['error'], 'machines' => []], $res['status'] >= 400 && $res['status'] < 600 ? $res['status'] : 502);
        }

        return response()->json($res['data']);
    }

    public function documents()
    {
        $res = $this->ragService->getDocuments();
        if (!$res['ok']) {
            return response()->json(['message' => $res['error'], 'documents' => []], $res['status'] >= 400 && $res['status'] < 600 ? $res['status'] : 502);
        }

        return response()->json($res['data']);
    }

    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|min:1|max:2000',
            'machine_name' => 'nullable|string|max:150',
            'provider' => 'nullable|string|in:auto,gemini,groq,local_mysql,external_ollama',
            'chat_history' => 'nullable|array|max:20',
            'chat_history.*.role' => 'required_with:chat_history|string|in:user,assistant',
            'chat_history.*.content' => 'required_with:chat_history|string|max:12000',
        ]);

        $res = $this->ragService->chat(
            $validated['message'],
            $validated['machine_name'] ?? null,
            $validated['chat_history'] ?? [],
            $validated['provider'] ?? 'auto'
        );

        if (!$res['ok']) {
            return response()->json([
                'message' => $res['error'],
                'ai_status' => $res['status'],
            ], $res['status'] >= 400 && $res['status'] < 600 ? $res['status'] : 502);
        }

        $data = $res['data'] ?? [];
        // Strip internal scores from citations before sending to ERP end users (per ERP_INTEGRATION.md)
        $citations = [];
        if (empty($data['is_fallback']) && is_array($data['sources'] ?? null)) {
            foreach ($data['sources'] as $source) {
                if (!is_array($source)) {
                    continue;
                }
                $pages = $source['page_numbers'] ?? (isset($source['page_number']) ? [$source['page_number']] : []);
                $citations[] = [
                    'doc_id' => $source['doc_id'] ?? null,
                    'file' => $source['source_file'] ?? ($source['document_name'] ?? 'Manual'),
                    'pages' => array_values(array_filter((array) $pages)),
                ];
            }
        }

        AuditLogger::log(
            $request,
            'AI_RAG_CHAT',
            'rag_assistant',
            $validated['machine_name'] ?? 'all_machines',
            'Asked RAG technical assistant',
            null,
            [
                'detected_language' => $data['detected_language'] ?? null,
                'is_fallback' => (bool) ($data['is_fallback'] ?? false),
                'citations_count' => count($citations),
            ]
        );

        return response()->json([
            'answer' => $data['answer'] ?? '',
            'language' => $data['detected_language'] ?? null,
            'is_fallback' => (bool) ($data['is_fallback'] ?? false),
            'provider_used' => $res['provider_used'] ?? 'local_mysql',
            'quota_exceeded' => (bool) ($res['quota_exceeded'] ?? false),
            'notice' => $res['notice'] ?? null,
            'citations' => $citations,
        ]);
    }

    public function uploadDocument(Request $request)
    {
        $maxKb = $this->ragService->maxUploadKb();
        $validated = $request->validate([
            'file' => "required|file|mimes:pdf,docx,doc,txt,csv,xlsx,xls|max:{$maxKb}",
            'original_file' => "nullable|file|mimes:pdf,docx,doc,txt,csv,xlsx,xls|max:{$maxKb}",
            'machine_name' => 'nullable|string|max:150',
        ]);

        $res = $this->ragService->uploadDocument(
            $request->file('file'),
            $validated['machine_name'] ?? null,
            $request->user()?->name,
            $request->file('original_file')
        );

        if (!$res['ok']) {
            return response()->json([
                'message' => $res['error'],
                'ai_status' => $res['status'],
            ], $res['status'] >= 400 && $res['status'] < 600 ? $res['status'] : 502);
        }

        AuditLogger::log(
            $request,
            'AI_RAG_UPLOAD',
            'rag_documents',
            $validated['machine_name'] ?? 'general',
            'Uploaded manual to RAG knowledge base',
            null,
            [
                'filename' => mb_substr($request->file('file')->getClientOriginalName() ?: 'manual', 0, 120),
            ]
        );

        return response()->json($res['data']);
    }

    public function viewDocument(string $docId)
    {
        $info = $this->ragService->getArchivedFilePath($docId);
        if (!$info) {
            return response()->json([
                'message' => 'Original file is not archived for this document. Delete and re-upload it once to enable browser preview.',
            ], 404);
        }

        $safeDownloadName = preg_replace('/[^\w.\- ]+/u', '_', $info['filename']) ?: ('manual.' . $info['extension']);

        return response()->file($info['path'], [
            'Content-Type' => $info['mime'],
            'Content-Disposition' => 'inline; filename="' . $safeDownloadName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function deleteDocument(Request $request, string $docId)
    {
        $res = $this->ragService->deleteDocument($docId);
        if (!$res['ok']) {
            return response()->json([
                'message' => $res['error'],
                'ai_status' => $res['status'],
            ], $res['status'] >= 400 && $res['status'] < 600 ? $res['status'] : 502);
        }

        AuditLogger::log(
            $request,
            'AI_RAG_DELETE',
            'rag_documents',
            mb_substr($docId, 0, 100),
            'Deleted manual from RAG knowledge base'
        );

        return response()->json($res['data']);
    }
}
