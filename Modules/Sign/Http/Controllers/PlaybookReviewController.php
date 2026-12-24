<?php

namespace Modules\Sign\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Sign\Services\PlaybookReviewService;

class PlaybookReviewController extends Controller
{
    public function __construct(private PlaybookReviewService $service) {}

    public function index()
    {
        return view('sign::playbook-review.index');
    }

    // 1. POST /ai/playbook-review/analyze
    public function analyze(Request $request): JsonResponse
    {
        $data = $request->validate([
            'clause_text' => 'required|string|max:5000',
            'playbook_text' => 'required|string|max:5000',
            'contract_type' => 'nullable|string|max:100',
            'playbook_version' => 'nullable|string|max:50',
            'check_condition' => 'nullable|string|max:150',
        ]);

        $payload = [
            'clause_text' => $data['clause_text'],
            'playbook_text' => $data['playbook_text'],
            'contract_type' => $data['contract_type'] ?? 'service',
            'playbook_version' => $data['playbook_version'] ?? 'v1.0',
            'check_condition' => $data['check_condition'] ?? 'general',
        ];

        $jobId = (string) Str::uuid();
        $prediction = $this->service->analyze($payload);
        $record = [
            'job_id' => $jobId,
            'status' => ($prediction['status'] ?? 'ok') === 'model_down' ? 'failed' : 'pending_review',
            'input' => $payload,
            'result' => $prediction,
            'decision' => null,
            'created_at' => now()->toIso8601String(),
        ];
        Cache::put("sig_ai02_{$jobId}", $record, now()->addHours(24));

        return response()->json($record);
    }

    // 2. GET /ai/playbook-review/{jobId}
    public function show(string $jobId): JsonResponse
    {
        $record = Cache::get("sig_ai02_{$jobId}");
        if (!$record) {
            return response()->json(['message' => 'Job not found'], 404);
        }
        return response()->json($record);
    }

    // 3. POST /ai/playbook-review/{jobId}/accept
    public function accept(Request $request, string $jobId): JsonResponse
    {
        return $this->decide($request, $jobId, 'accepted');
    }

    // 4. POST /ai/playbook-review/{jobId}/reject
    public function reject(Request $request, string $jobId): JsonResponse
    {
        return $this->decide($request, $jobId, 'rejected');
    }

    private function decide(Request $request, string $jobId, string $decision): JsonResponse
    {
        $record = Cache::get("sig_ai02_{$jobId}");
        if (!$record) {
            return response()->json(['message' => 'Job not found'], 404);
        }
        $record['status'] = $decision;
        $record['decision'] = [
            'action' => $decision,
            'note' => (string) $request->input('note', ''),
            'decided_by' => optional($request->user())->id ?? 'reviewer',
            'decided_at' => now()->toIso8601String(),
        ];
        Cache::put("sig_ai02_{$jobId}", $record, now()->addHours(24));
        return response()->json($record);
    }
}