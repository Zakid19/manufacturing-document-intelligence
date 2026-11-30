<?php

namespace App\Modules\Intelligence\DTOs;

final readonly class DocumentInformationExtractionResult
{
  public function __construct(
    public string $documentTypeCode,
    public array $fields,
    public array $items,
    public array $evidence,
    public string $provider,
    public ?string $model,
    public int $promptVersion,
  ) {}

  public function toArray(): array
  {
    return [
      'document_type_code' => $this->documentTypeCode,
      'fields' => $this->fields,
      'items' => $this->items,
      'evidence' => $this->evidence,
      'provider' => $this->provider,
      'model' => $this->model,
      'prompt_version' => $this->promptVersion,
    ];
  }
}
