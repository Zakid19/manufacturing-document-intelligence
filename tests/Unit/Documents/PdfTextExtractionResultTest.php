<?php

namespace Tests\Unit\Documents;

use App\Modules\Documents\DTOs\PdfTextExtractionResult;
use PHPUnit\Framework\TestCase;

class PdfTextExtractionResultTest extends TestCase
{
  public function test_it_converts_all_properties_to_expected_array_keys(): void
  {
    $result = new PdfTextExtractionResult(
      text: 'Purchase Order PO-001',
      pageCount: 2,
      characterCount: 22,
      hasExtractableText: true,
      sha256Hash: str_repeat('a', 64),
      fileSizeBytes: 4096,
    );

    $this->assertSame([
      'text' => 'Purchase Order PO-001',
      'page_count' => 2,
      'character_count' => 22,
      'has_extractable_text' => true,
      'sha256_hash' => str_repeat('a', 64),
      'file_size_bytes' => 4096,
    ], $result->toArray());
  }

  public function test_it_preserves_empty_or_non_extractable_pdf_metadata(): void
  {
    $result = new PdfTextExtractionResult(
      text: '',
      pageCount: 1,
      characterCount: 0,
      hasExtractableText: false,
      sha256Hash: str_repeat('b', 64),
      fileSizeBytes: 1024,
    );

    $this->assertSame('', $result->text);
    $this->assertFalse($result->hasExtractableText);
    $this->assertSame(0, $result->characterCount);
    $this->assertSame(1, $result->toArray()['page_count']);
  }
}
