<?php

namespace Modules\Sign\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Sign\Services\DecisionService;

class SignDecisionController extends Controller
{
    public function __construct(protected DecisionService $decisionService)
    {
    }

    public function pending(Request $request): JsonResponse
    {
        $items = $this->decisionService->getPendingDocuments($request->user()->id);

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ]);
    }

    public function signingView(Request $request, int $id)
    {
        $data = $this->decisionService->getSigningView($id, $request->user()->id);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'data' => $data,
            ]);
        }

        return view('sign::signing.view', $data);
    }

    public function sign(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'checksum' => ['required', 'string', 'size:64'],
            'signature_note' => ['nullable', 'string', 'max:500'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key', (string) Str::uuid());

        $evidence = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'signature_note' => $validated['signature_note'] ?? null,
        ];

        $decision = $this->decisionService->sign(
            $id,
            $request->user()->id,
            $validated['checksum'],
            $idempotencyKey,
            $evidence
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Xác nhận ký thành công.',
            'data' => $decision,
        ]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'checksum' => ['required', 'string', 'size:64'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key', (string) Str::uuid());

        $evidence = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        $decision = $this->decisionService->reject(
            $id,
            $request->user()->id,
            $validated['reason'],
            $validated['checksum'],
            $idempotencyKey,
            $evidence
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đã ghi nhận từ chối ký.',
            'data' => $decision,
        ]);
    }

    public function decisions(int $id): JsonResponse
    {
        $history = $this->decisionService->getHistory($id);

        return response()->json([
            'status' => 'success',
            'data' => $history,
        ]);
    }
}