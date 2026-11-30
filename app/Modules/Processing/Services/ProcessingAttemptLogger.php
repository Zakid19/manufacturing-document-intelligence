<?php

namespace App\Modules\Processing\Services;

use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentProcessingLog;

class ProcessingAttemptLogger
{
  /**
   * Record a processing stage event.
   *
   * Raw responses are intentionally not stored by default
   * because they may contain sensitive business information.
   */
  public function log(
    DocumentProcessingAttempt $attempt,
    string $stage,
    string $status,
    ?string $message = null,
    array $metadata = [],
    ?int $durationMs = null,
    ?string $rawResponse = null
  ): DocumentProcessingLog {
    return $attempt->logs()->create([
      'stage' => $stage,
      'status' => $status,
      'message' => $message,
      'metadata' => empty($metadata) ? null : $metadata,
      'duration_ms' => $durationMs,
      'raw_response' => $rawResponse,
    ]);
  }
}
