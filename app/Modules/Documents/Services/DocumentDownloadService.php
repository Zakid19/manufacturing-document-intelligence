<?php

namespace App\Modules\Documents\Services;

use App\Models\DocumentFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadService
{
  public function __construct(
    private readonly DocumentFileIntegrityService $integrityService
  ) {}

  public function download(
    DocumentFile $documentFile
  ): StreamedResponse {
    $configuredDisk = (string) config(
      'document-storage.disk',
      'private_documents'
    );

    if ($documentFile->storage_disk !== $configuredDisk) {
      throw new RuntimeException(
        'Unauthorized document storage disk.'
      );
    }

    $isValid = $this->integrityService->verify(
      $documentFile
    );

    if (! $isValid) {
      throw new RuntimeException(
        'Document file is missing or its integrity verification failed.'
      );
    }

    $filename = basename(
      str_replace(
        '\\',
        '/',
        $documentFile->original_filename
      )
    );

    $filename = preg_replace(
      '/[\r\n"]/',
      '_',
      $filename
    );

    return Storage::disk($configuredDisk)->download(
      $documentFile->storage_path,
      $filename,
      [
        'Content-Type' => 'application/pdf',
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'private, no-store, max-age=0',
        'Pragma' => 'no-cache',
      ]
    );
  }
}
