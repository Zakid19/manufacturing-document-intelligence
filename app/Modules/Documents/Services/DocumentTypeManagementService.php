<?php

namespace App\Modules\Documents\Services;

use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentTypeManagementService
{
  public function create(array $data): DocumentType
  {
    return DB::transaction(function () use ($data) {
      $documentType = new DocumentType();

      $documentType->forceFill([
        'code' => strtoupper(trim($data['code'])),
        'name' => trim($data['name']),
        'description' => $data['description'] ?? null,
        'is_active' => true,
      ]);

      $documentType->save();

      return $documentType;
    });
  }

  public function update(
    DocumentType $documentType,
    array $data
  ): DocumentType {
    return DB::transaction(function () use ($documentType, $data) {
      $documentType = DocumentType::query()
        ->lockForUpdate()
        ->findOrFail($documentType->id);

      $documentType->forceFill([
        'code' => strtoupper(trim($data['code'])),
        'name' => trim($data['name']),
        'description' => $data['description'] ?? null,
      ]);

      $documentType->save();

      return $documentType;
    });
  }

  public function activate(DocumentType $documentType): DocumentType
  {
    return $this->changeStatus($documentType, true);
  }

  public function deactivate(DocumentType $documentType): DocumentType
  {
    return $this->changeStatus($documentType, false);
  }

  private function changeStatus(
    DocumentType $documentType,
    bool $isActive
  ): DocumentType {
    return DB::transaction(function () use ($documentType, $isActive) {
      $documentType = DocumentType::query()
        ->lockForUpdate()
        ->findOrFail($documentType->id);

      if ((bool) $documentType->is_active === $isActive) {
        throw ValidationException::withMessages([
          'document_type' => $isActive
            ? 'Document type is already active.'
            : 'Document type is already inactive.',
        ]);
      }

      $documentType->is_active = $isActive;
      $documentType->save();

      return $documentType;
    });
  }
}
