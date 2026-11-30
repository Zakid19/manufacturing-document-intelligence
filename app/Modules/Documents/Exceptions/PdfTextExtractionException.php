<?php

namespace App\Modules\Documents\Exceptions;

use RuntimeException;

class PdfTextExtractionException extends RuntimeException
{
  public static function integrityFailure(): self
  {
    return new self(
      'PDF file is missing or failed integrity verification.'
    );
  }

  public static function invalidFileSize(): self
  {
    return new self(
      'PDF file size does not match its recorded metadata.'
    );
  }

  public static function invalidPdf(): self
  {
    return new self(
      'PDF file could not be parsed or contains no valid pages.'
    );
  }

  public static function extractionFailed(
    ?\Throwable $previous = null
  ): self {
    return new self(
      'An unexpected error occurred during PDF text extraction.',
      0,
      $previous
    );
  }
}
