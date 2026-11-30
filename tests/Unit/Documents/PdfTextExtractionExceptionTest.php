<?php

namespace Tests\Unit\Documents;

use App\Modules\Documents\Exceptions\PdfTextExtractionException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PdfTextExtractionExceptionTest extends TestCase
{
    public function test_it_creates_integrity_failure_exception(): void
    {
        $exception = PdfTextExtractionException::integrityFailure();

        $this->assertSame(
            'PDF file is missing or failed integrity verification.',
            $exception->getMessage(),
        );
    }

    public function test_it_creates_invalid_file_size_exception(): void
    {
        $exception = PdfTextExtractionException::invalidFileSize();

        $this->assertSame(
            'PDF file size does not match its recorded metadata.',
            $exception->getMessage(),
        );
    }

    public function test_it_creates_invalid_pdf_exception(): void
    {
        $exception = PdfTextExtractionException::invalidPdf();

        $this->assertSame(
            'PDF file could not be parsed or contains no valid pages.',
            $exception->getMessage(),
        );
    }

    public function test_it_preserves_previous_exception_when_extraction_fails(): void
    {
        $previous = new RuntimeException('Parser failure.');

        $exception = PdfTextExtractionException::extractionFailed($previous);

        $this->assertSame(
            'An unexpected error occurred during PDF text extraction.',
            $exception->getMessage(),
        );
        $this->assertSame($previous, $exception->getPrevious());
    }
}
