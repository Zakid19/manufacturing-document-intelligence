<?php

namespace App\Modules\Documents\Services;

use App\Models\DocumentFile;
use App\Modules\Documents\DTOs\PdfTextExtractionResult;
use App\Modules\Documents\Exceptions\PdfTextExtractionException;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfTextExtractionService
{
  public function __construct(
    private readonly DocumentFileIntegrityService $integrityService
  ) {}

  public function extract(
    DocumentFile $documentFile
  ): PdfTextExtractionResult {
    try {
      $this->validateFileMetadata($documentFile);

      $isValid = $this->integrityService->verify(
        $documentFile
      );

      if (! $isValid) {
        throw PdfTextExtractionException::integrityFailure();
      }

      $disk = Storage::disk($documentFile->storage_disk);

      $contents = $disk->get(
        $documentFile->storage_path
      );

      if (! is_string($contents) || $contents === '') {
        throw PdfTextExtractionException::integrityFailure();
      }

      $actualSize = strlen($contents);

      if ($actualSize !== (int) $documentFile->size_bytes) {
        throw PdfTextExtractionException::invalidFileSize();
      }

      $actualHash = hash('sha256', $contents);

      $expectedHash = strtolower(
        $documentFile->sha256_hash
      );

      if (! hash_equals($expectedHash, $actualHash)) {
        throw PdfTextExtractionException::integrityFailure();
      }

      return $this->parsePdf(
        $contents,
        $actualHash,
        $actualSize
      );
    } catch (PdfTextExtractionException $exception) {
      throw $exception;
    } catch (Throwable $exception) {
      report($exception);

      throw PdfTextExtractionException::extractionFailed(
        $exception
      );
    }
  }

  private function validateFileMetadata(
    DocumentFile $documentFile
  ): void {
    $configuredDisk = (string) config(
      'document-storage.disk',
      'private_documents'
    );

    if ($documentFile->storage_disk !== $configuredDisk) {
      throw PdfTextExtractionException::integrityFailure();
    }

    if (
      strtolower((string) $documentFile->extension) !== 'pdf' ||
      strtolower((string) $documentFile->mime_type) !== 'application/pdf'
    ) {
      throw PdfTextExtractionException::invalidPdf();
    }

    $maxFileSize = (
      (int) config(
        'document-storage.max_file_size_kb',
        10240
      )
    ) * 1024;

    if (
      (int) $documentFile->size_bytes <= 0 ||
      (int) $documentFile->size_bytes > $maxFileSize
    ) {
      throw PdfTextExtractionException::invalidFileSize();
    }
  }

  private function parsePdf(
    string $contents,
    string $sha256Hash,
    int $fileSizeBytes
  ): PdfTextExtractionResult {
    try {
      $parser = new Parser();

      $pdf = $parser->parseContent($contents);

      $pages = $pdf->getPages();

      $pageCount = count($pages);

      if ($pageCount < 1) {
        throw PdfTextExtractionException::invalidPdf();
      }

      $text = $pdf->getText();

      $text = str_replace("\0", '', $text);

      $text = str_replace(
        ["\r\n", "\r"],
        "\n",
        $text
      );

      $text = trim($text);

      $characterCount = mb_strlen($text, 'UTF-8');

      return new PdfTextExtractionResult(
        text: $text,
        pageCount: $pageCount,
        characterCount: $characterCount,
        hasExtractableText: $characterCount > 0,
        sha256Hash: $sha256Hash,
        fileSizeBytes: $fileSizeBytes,
      );
    } catch (PdfTextExtractionException $exception) {
      throw $exception;
    } catch (Throwable $exception) {
      throw PdfTextExtractionException::extractionFailed(
        $exception
      );
    }
  }
}
