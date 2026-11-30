<?php

namespace App\Modules\Intelligence\DTOs;

final readonly class DocumentClassificationResult
{
  public function __construct(
    public string $status,
    public ?int $documentTypeId,
    public ?string $documentTypeCode,
    public ?float $confidence,
    public array $evidence,
    public ?string $reason,
    public string $provider,
    public ?string $model,
    public ?int $promptVersion,
    public bool $requiresVisualProcessing = false,
  ) {}

  public function toArray(): array
  {
    return [
      'status' => $this->status,
      'document_type_id' => $this->documentTypeId,
      'document_type_code' => $this->documentTypeCode,
      'confidence' => $this->confidence,
      'evidence' => $this->evidence,
      'reason' => $this->reason,
      'provider' => $this->provider,
      'model' => $this->model,
      'prompt_version' => $this->promptVersion,
      'requires_visual_processing' => $this->requiresVisualProcessing,
    ];
  }
}
