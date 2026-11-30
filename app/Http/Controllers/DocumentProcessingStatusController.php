<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentProcessingStatusController extends Controller
{
    public function __invoke(
        Request $request,
        Document $document
    ): JsonResponse {
        $this->authorize('view', $document);

        $attempt = $document->processingAttempts()
            ->with([
                'logs' => fn($query) => $query
                    ->orderBy('created_at')
                    ->orderBy('id'),
            ])
            ->latest('id')
            ->first();

        return response()->json([
            'document_status' => $document->fresh()->status,
            'attempt' => $attempt ? [
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'provider' => $attempt->provider,
                'model_name' => $attempt->model_name,
                'created_at' => $attempt->created_at?->toIso8601String(),
                'started_at' => $attempt->started_at?->toIso8601String(),
                'completed_at' => $attempt->completed_at?->toIso8601String(),
                'error_code' => $attempt->error_code,
                'error_message' => $attempt->error_message,
                'logs' => $attempt->logs->map(fn($log) => [
                    'stage' => $log->stage,
                    'status' => $log->status,
                    'message' => $log->message,
                    'duration_ms' => $log->duration_ms,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])->values(),
            ] : null,
            'checked_at' => now()->toIso8601String(),
        ]);
    }
}
