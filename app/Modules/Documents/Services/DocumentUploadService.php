<?php

namespace App\Modules\Documents\Services;

use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\DocumentType;
use App\Models\User;
use App\Modules\Audit\Services\AuditLogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DocumentUploadService
{
  public function __construct(
    private readonly DocumentDuplicateDetectionService $duplicateDetectionService,
    private readonly AuditLogService $auditLogService
  ) {}

  public function upload(
    User $user,
    int $documentTypeId,
    UploadedFile $file
  ): Document {
    $disk = (string) config(
      'document-storage.disk',
      'private_documents'
    );

    $directory = trim(
      (string) config('document-storage.directory', 'documents'),
      '/'
    );

    $documentType = DocumentType::query()
      ->whereKey($documentTypeId)
      ->where('is_active', true)
      ->first();

    if (! $documentType) {
      throw ValidationException::withMessages([
        'document_type_id' => 'Document type tidak tersedia atau sudah dinonaktifkan.',
      ]);
    }

    $realPath = $file->getRealPath();

    if (! $realPath || ! is_file($realPath)) {
      throw new RuntimeException(
        'File upload sementara tidak ditemukan.'
      );
    }

    $sha256 = hash_file('sha256', $realPath);

    if (! $sha256) {
      throw new RuntimeException(
        'Gagal menghitung SHA-256 file.'
      );
    }

    $storedFilename = Str::ulid() . '.pdf';

    $storagePath = Storage::disk($disk)->putFileAs(
      $directory,
      $file,
      $storedFilename
    );

    if (! is_string($storagePath) || $storagePath === '') {
      throw new RuntimeException(
        'Gagal menyimpan file ke private storage.'
      );
    }

    try {
      return DB::transaction(function () use (
        $user,
        $documentTypeId,
        $file,
        $disk,
        $storagePath,
        $sha256
      ) {
        $documentType = DocumentType::query()
          ->whereKey($documentTypeId)
          ->lockForUpdate()
          ->firstOrFail();

        if (! $documentType->is_active) {
          throw ValidationException::withMessages([
            'document_type_id' => 'Document type sudah dinonaktifkan.',
          ]);
        }

        $document = Document::create([
          'document_code' => 'DOC-' . Str::ulid(),
          'document_type_id' => $documentType->id,
          'status' => Document::STATUS_UPLOADED,
          'uploaded_by' => $user->id,
        ]);

        DocumentFile::create([
          'document_id' => $document->id,
          'original_filename' => $file->getClientOriginalName(),
          'storage_disk' => $disk,
          'storage_path' => $storagePath,
          'mime_type' => $file->getMimeType()
            ?: 'application/pdf',
          'extension' => 'pdf',
          'size_bytes' => $file->getSize(),
          'sha256_hash' => $sha256,
          'uploaded_at' => now(),
        ]);

        try {
          $this->duplicateDetectionService
            ->detectExactFileDuplicates($document);
        } catch (Throwable $exception) {
          report($exception);
        }

        // Record successful document upload.
        $this->auditLogService->record(
          $user,
          $document,
          'document.uploaded',
          'Document uploaded successfully.',
          [
            'document_code' => $document->document_code,
            'document_type_id' => $documentType->id,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'sha256_hash' => $sha256,
          ]
        );

        return $document->load([
          'documentType',
          'file',
          'uploader',
        ]);
      });
    } catch (Throwable $exception) {
      try {
        Storage::disk($disk)->delete($storagePath);
      } catch (Throwable $cleanupException) {
        report($cleanupException);
      }

      throw $exception;
    }
  }
}
