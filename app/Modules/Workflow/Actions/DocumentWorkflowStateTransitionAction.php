<?php

namespace App\Modules\Workflow\Actions;

use App\Models\Document;
use Illuminate\Validation\ValidationException;

class DocumentWorkflowStateTransitionAction
{
  public function execute(
    Document $document,
    array $allowedCurrentStatuses,
    string $targetStatus
  ): Document {
    if (! in_array($document->status, $allowedCurrentStatuses, true)) {
      throw ValidationException::withMessages([
        'document' => 'Transisi status dokumen tidak diizinkan dari status saat ini.',
      ]);
    }

    $document->update([
      'status' => $targetStatus,
    ]);

    return $document->refresh();
  }
}
