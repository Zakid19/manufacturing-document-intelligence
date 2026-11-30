<?php

namespace App\Modules\Documents\DTOs;

final readonly class PdfTextExtractionResult
{
  public function __construct(
    public string $text,
    public int $pageCount,
    public int $characterCount,
    public bool $hasExtractableText,
    public string $sha256Hash,
    public int $fileSizeBytes,
  ) {}

  public function toArray(): array
  {
    return [
      'text' => $this->text,
      'page_count' => $this->pageCount,
      'character_count' => $this->characterCount,
      'has_extractable_text' => $this->hasExtractableText,
      'sha256_hash' => $this->sha256Hash,
      'file_size_bytes' => $this->fileSizeBytes,
    ];
  }
}
