<?php

namespace App\Modules\Documents\Services;

use App\Models\DocumentFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DocumentFileIntegrityService
{
  /**
   * Verify stored file against its recorded SHA-256 hash.
   *
   * Returns false if the file is missing or its hash does not match.
   */
  public function verify(DocumentFile $documentFile): bool
  {
    $configuredDisk = (string) config(
      'document-storage.disk',
      'private_documents'
    );

    if ($documentFile->storage_disk !== $configuredDisk) {
      throw new RuntimeException(
        'Document file references an unauthorized storage disk.'
      );
    }

    $path = str_replace('\\', '/', $documentFile->storage_path);

    if (
      $path === '' ||
      str_starts_with($path, '/') ||
      preg_match('/(^|\/)\.\.(\/|$)/', $path)
    ) {
      throw new RuntimeException(
        'Document file contains an invalid storage path.'
      );
    }

    $expectedHash = strtolower($documentFile->sha256_hash);

    if (! preg_match('/\A[a-f0-9]{64}\z/', $expectedHash)) {
      throw new RuntimeException(
        'Document file has an invalid SHA-256 reference.'
      );
    }

    $disk = Storage::disk($configuredDisk);

    if (! $disk->exists($path)) {
      return false;
    }

    $stream = $disk->readStream($path);

    if (! is_resource($stream)) {
      return false;
    }

    try {
      $context = hash_init('sha256');

      $bytesProcessed = hash_update_stream(
        $context,
        $stream
      );

      if ($bytesProcessed === false) {
        return false;
      }

      $actualHash = hash_final($context);

      return hash_equals($expectedHash, $actualHash);
    } finally {
      if (is_resource($stream)) {
        fclose($stream);
      }
    }
  }
}
