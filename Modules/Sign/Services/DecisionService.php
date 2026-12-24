<?php

namespace Modules\Sign\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Sign\Models\SignDecision;
use Modules\Sign\Models\SignDocument;
use Modules\Sign\Models\Signer;
use RuntimeException;

class DecisionService
{
    public function getPendingDocuments(int $userId)
    {
        return Signer::with(['document', 'route'])
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->whereNotNull('verified_at')
            ->whereHas('document', function ($q) {
                $q->where('status', 'in_progress');
            })
            ->get();
    }

    public function getSigningView(int $documentId, int $userId): array
    {
        $document = SignDocument::with('signers')->findOrFail($documentId);
        $signer = $this->findAuthorizedSigner($documentId, $userId);

        $this->ensureValidTurnAndStatus($document, $signer);

        return [
            'document' => $document,
            'signer' => $signer,
            'checksum' => $document->checksum,
        ];
    }

    public function sign(
        int $documentId,
        int $userId,
        string $clientChecksum,
        string $idempotencyKey,
        array $evidence = []
    ): SignDecision {
        return $this->recordDecision(
            $documentId,
            $userId,
            'signed',
            null,
            $clientChecksum,
            $idempotencyKey,
            $evidence
        );
    }

    public function reject(
        int $documentId,
        int $userId,
        string $reason,
        string $clientChecksum,
        string $idempotencyKey,
        array $evidence = []
    ): SignDecision {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Vui lòng nhập lý do từ chối ký.',
            ]);
        }

        return $this->recordDecision(
            $documentId,
            $userId,
            'rejected',
            $reason,
            $clientChecksum,
            $idempotencyKey,
            $evidence
        );
    }

    public function getHistory(int $documentId)
    {
        return SignDecision::with('signer')
            ->where('document_id', $documentId)
            ->orderBy('decided_at', 'asc')
            ->get();
    }

    protected function recordDecision(
        int $documentId,
        int $userId,
        string $decisionType,
        ?string $reason,
        string $clientChecksum,
        string $idempotencyKey,
        array $evidence
    ): SignDecision {
        return DB::transaction(function () use (
            $documentId,
            $userId,
            $decisionType,
            $reason,
            $clientChecksum,
            $idempotencyKey,
            $evidence
        ) {
            $existingByKey = SignDecision::where('idempotency_key', $idempotencyKey)->first();
            if ($existingByKey) {
                return $existingByKey;
            }

            $document = SignDocument::where('id', $documentId)->lockForUpdate()->firstOrFail();
            $signer = Signer::where('document_id', $documentId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (!$signer) {
                throw new RuntimeException('Bạn không có quyền ký hồ sơ này.', 403);
            }

            $existingDecision = SignDecision::where('document_id', $documentId)
                ->where('signer_id', $signer->id)
                ->first();
            if ($existingDecision) {
                throw new RuntimeException('Bạn đã đưa ra quyết định cho hồ sơ này trước đó.', 409);
            }

            $this->ensureValidTurnAndStatus($document, $signer);
            $this->verifyChecksum($document, $clientChecksum);

            $decision = SignDecision::create([
                'document_id' => $document->id,
                'signer_id' => $signer->id,
                'decision' => $decisionType,
                'reason' => $reason,
                'checksum_verified' => $document->checksum,
                'idempotency_key' => $idempotencyKey,
                'evidence' => array_merge($evidence, [
                    'recorded_at_utc' => now()->toIso8601String(),
                ]),
                'decided_at' => now(),
            ]);

            $signer->update([
                'status' => $decisionType,
                'decided_at' => now(),
            ]);

            return $decision;
        });
    }

    protected function findAuthorizedSigner(int $documentId, int $userId): Signer
    {
        $signer = Signer::where('document_id', $documentId)
            ->where('user_id', $userId)
            ->first();

        if (!$signer) {
            throw new RuntimeException('Bạn không có trong danh sách người ký của hồ sơ này.', 403);
        }

        return $signer;
    }

    protected function ensureValidTurnAndStatus(SignDocument $document, Signer $signer): void
    {
        if ($document->status !== 'in_progress') {
            throw new RuntimeException('Hồ sơ không ở trạng thái chờ ký.', 422);
        }

        if ($document->expires_at && now()->greaterThan($document->expires_at)) {
            throw new RuntimeException('Hồ sơ đã hết hạn ký.', 422);
        }

        if (is_null($signer->verified_at)) {
            throw new RuntimeException('Bạn cần xác minh lời mời ký trước khi thực hiện.', 403);
        }

        if ($signer->status !== 'pending') {
            throw new RuntimeException('Lượt ký của bạn không còn hiệu lực.', 409);
        }

        if ($document->current_step !== null && $signer->step_order > $document->current_step) {
            throw new RuntimeException('Chưa đến lượt ký của bạn.', 422);
        }
    }

    protected function verifyChecksum(SignDocument $document, string $clientChecksum): void
    {
        if (!hash_equals((string) $document->checksum, $clientChecksum)) {
            throw new RuntimeException('Checksum tài liệu không khớp với bản gốc.', 422);
        }

        if ($document->file_path && Storage::exists($document->file_path)) {
            $actualHash = hash_file('sha256', Storage::path($document->file_path));
            if (!hash_equals((string) $document->checksum, $actualHash)) {
                throw new RuntimeException('Tài liệu lưu trữ đã bị thay đổi (checksum sai lệch).', 422);
            }
        }
    }
}