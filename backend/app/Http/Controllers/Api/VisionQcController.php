<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\VisionQcService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisionQcController extends Controller
{
    public function __construct(private readonly VisionQcService $visionService)
    {
    }

    /**
     * GET /api/v1/ai/vision/status
     */
    public function status(Request $request)
    {
        $forceRefresh = $request->boolean('refresh', false);
        $health = $this->visionService->health($forceRefresh);

        return response()->json([
            'service' => 'Cosmetics AI Visual Inspection (YOLO11 + AnomalyCLIP)',
            'max_upload_kb' => $this->visionService->maxUploadKb(),
            'health' => $health,
        ]);
    }

    /**
     * GET /api/v1/ai/vision/samples
     * List recent QC samples so visual inspection plugs directly into Stage 5 (Quality & Release).
     */
    public function samples()
    {
        $samples = DB::table('qc_samples')
            ->select('id', 'sample_number', 'batch_number', 'product_name', 'status', 'analyst_name', 'created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'samples' => $samples,
        ]);
    }

    /**
     * POST /api/v1/ai/vision/inspect
     * Upload a packaging/product image for YOLO11 + AnomalyCLIP inspection.
     * Optionally records the pass/fail result directly into qc_test_results for the selected QC sample.
     */
    public function inspect(Request $request)
    {
        $maxKb = $this->visionService->maxUploadKb();

        $validated = $request->validate([
            'file' => "required|file|image|mimes:jpeg,jpg,png,webp,bmp|max:{$maxKb}",
            'sample_number' => 'nullable|string|max:100|exists:qc_samples,sample_number',
            'record_as_qc_test' => 'nullable|boolean',
        ]);

        $file = $request->file('file');
        $result = $this->visionService->inspectImage($file);

        if (!$result['ok']) {
            return response()->json([
                'message' => $result['error'],
                'ai_status' => $result['status'],
            ], $result['status'] >= 400 && $result['status'] < 600 ? $result['status'] : 502);
        }

        $inspection = $result['data'] ?? [];
        $statusLabel = strtoupper((string) ($inspection['status'] ?? 'UNKNOWN'));
        $anomalyScore = $inspection['anomaly_score'] ?? null;
        $threshold = $inspection['anomaly_threshold'] ?? 0.85;
        $detectionCount = (int) ($inspection['detection_count'] ?? 0);

        $linkedSample = null;
        $qcTestRecorded = false;
        $qcTestNote = null;

        if (!empty($validated['sample_number'])) {
            $linkedSample = DB::table('qc_samples')
                ->where('sample_number', $validated['sample_number'])
                ->first();

            if ($linkedSample && $request->boolean('record_as_qc_test', false)) {
                // GMP / 21 CFR Part 11 integrity: never mutate QC lab tests after QA Approved/Rejected sign-off
                if ($linkedSample->status !== 'Pending QA release') {
                    $qcTestNote = "Sample {$linkedSample->sample_number} is already '{$linkedSample->status}'. Visual AI result was logged to audit trail only (lab tests are locked).";
                } else {
                    $testStatus = $statusLabel === 'GOOD' ? 'Pass' : 'Fail';
                    $scoreText = is_numeric($anomalyScore) ? number_format((float) $anomalyScore, 4) : 'N/A';
                    $actualText = "{$statusLabel} (score {$scoreText}, detections: {$detectionCount})";
                    $paramName = 'AI Visual Inspection (YOLO11 + AnomalyCLIP)';

                    $existing = DB::table('qc_test_results')
                        ->where('qc_sample_id', $linkedSample->id)
                        ->where('parameter_name', $paramName)
                        ->first();

                    if ($existing) {
                        DB::table('qc_test_results')
                            ->where('id', $existing->id)
                            ->update([
                                'min_spec' => '0.00',
                                'max_spec' => number_format((float) $threshold, 2),
                                'actual_result' => $actualText,
                                'status' => $testStatus,
                                'updated_at' => now(),
                            ]);
                    } else {
                        DB::table('qc_test_results')->insert([
                            'qc_sample_id' => $linkedSample->id,
                            'parameter_name' => $paramName,
                            'min_spec' => '0.00',
                            'max_spec' => number_format((float) $threshold, 2),
                            'actual_result' => $actualText,
                            'status' => $testStatus,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $qcTestRecorded = true;
                }
            }
        }

        // Log metadata only (never store multi-MB Base64 images in audit_logs)
        AuditLogger::log(
            $request,
            'AI_VISION_INSPECTION',
            $linkedSample ? 'qc_samples' : 'vision_qc',
            $linkedSample ? $linkedSample->sample_number : 'standalone',
            "Vision QC result: {$statusLabel}",
            null,
            [
                'status' => $statusLabel,
                'anomaly_score' => $anomalyScore,
                'anomaly_threshold' => $threshold,
                'detection_count' => $detectionCount,
                'batch_number' => $linkedSample->batch_number ?? null,
                'qc_test_recorded' => $qcTestRecorded,
                'filename' => mb_substr($file->getClientOriginalName() ?: 'upload', 0, 120),
            ]
        );

        return response()->json([
            'inspection' => $inspection,
            'sample' => $linkedSample ? [
                'sample_number' => $linkedSample->sample_number,
                'batch_number' => $linkedSample->batch_number,
                'product_name' => $linkedSample->product_name,
                'status' => $linkedSample->status,
            ] : null,
            'qc_test_recorded' => $qcTestRecorded,
            'qc_test_note' => $qcTestNote,
        ]);
    }
}
