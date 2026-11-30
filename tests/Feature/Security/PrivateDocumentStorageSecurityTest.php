<?php

namespace Tests\Feature\Security;

use App\Models\DocumentFile;
use App\Modules\Documents\Services\DocumentDownloadService;
use App\Modules\Documents\Services\DocumentFileIntegrityService;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PrivateDocumentStorageSecurityTest extends TestCase
{
  public function test_private_document_disk_is_not_configured_as_public_storage(): void
  {
    $disk = config('filesystems.disks.private_documents');

    $this->assertIsArray($disk);
    $this->assertSame('local', $disk['driver']);
    $this->assertSame(
      storage_path('app/private'),
      $disk['root']
    );
    $this->assertArrayNotHasKey('url', $disk);
    $this->assertNotSame('public', $disk['visibility'] ?? null);

    $this->assertSame(
      'private_documents',
      config('document-storage.disk')
    );
  }

  public function test_private_document_file_is_not_available_through_public_storage_url(): void
  {
    Storage::fake('private_documents');

    Storage::disk('private_documents')->put(
      'documents/confidential.pdf',
      '%PDF-1.4 private document'
    );

    $this->get('/storage/documents/confidential.pdf')
      ->assertNotFound();
  }

  public function test_download_service_returns_file_only_after_integrity_verification(): void
  {
    Storage::fake('private_documents');

    Storage::disk('private_documents')->put(
      'documents/confidential.pdf',
      '%PDF-1.4 private document'
    );

    config([
      'document-storage.disk' => 'private_documents',
    ]);

    $documentFile = new DocumentFile([
      'storage_disk' => 'private_documents',
      'storage_path' => 'documents/confidential.pdf',
      'original_filename' => 'confidential.pdf',
    ]);

    $integrity = Mockery::mock(DocumentFileIntegrityService::class);

    $integrity->shouldReceive('verify')
      ->once()
      ->with($documentFile)
      ->andReturnTrue();

    $response = app()->make(
      DocumentDownloadService::class,
      ['integrityService' => $integrity]
    )->download($documentFile);

    $cacheControl = $response->headers->get('Cache-Control');

    $this->assertNotNull($cacheControl);
    $this->assertStringContainsString('private', $cacheControl);
    $this->assertStringContainsString('no-store', $cacheControl);
    $this->assertStringContainsString('max-age=0', $cacheControl);

    $this->assertSame(
      'application/pdf',
      $response->headers->get('Content-Type')
    );

    $this->assertSame(
      'nosniff',
      $response->headers->get('X-Content-Type-Options')
    );

    $this->assertStringContainsString(
      'attachment',
      (string) $response->headers->get('Content-Disposition')
    );
  }

  public function test_download_service_rejects_a_file_from_a_different_storage_disk(): void
  {
    config([
      'document-storage.disk' => 'private_documents',
    ]);

    $documentFile = new DocumentFile([
      'storage_disk' => 'public',
      'storage_path' => 'documents/confidential.pdf',
      'original_filename' => 'confidential.pdf',
    ]);

    $integrity = Mockery::mock(DocumentFileIntegrityService::class);
    $integrity->shouldNotReceive('verify');

    $service = new DocumentDownloadService($integrity);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage(
      'Unauthorized document storage disk.'
    );

    $service->download($documentFile);
  }

  public function test_download_service_rejects_a_file_that_fails_integrity_verification(): void
  {
    config([
      'document-storage.disk' => 'private_documents',
    ]);

    $documentFile = new DocumentFile([
      'storage_disk' => 'private_documents',
      'storage_path' => 'documents/tampered.pdf',
      'original_filename' => 'tampered.pdf',
    ]);

    $integrity = Mockery::mock(DocumentFileIntegrityService::class);

    $integrity->shouldReceive('verify')
      ->once()
      ->with($documentFile)
      ->andReturnFalse();

    $service = new DocumentDownloadService($integrity);

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage(
      'Document file is missing or its integrity verification failed.'
    );

    $service->download($documentFile);
  }

  public function test_download_filename_is_sanitized_before_being_sent_to_the_browser(): void
  {
    Storage::fake('private_documents');

    Storage::disk('private_documents')->put(
      'documents/safe.pdf',
      '%PDF-1.4 private document'
    );

    config([
      'document-storage.disk' => 'private_documents',
    ]);

    $documentFile = new DocumentFile([
      'storage_disk' => 'private_documents',
      'storage_path' => 'documents/safe.pdf',
      'original_filename' => "../../invoice\r\n\".pdf",
    ]);

    $integrity = Mockery::mock(DocumentFileIntegrityService::class);

    $integrity->shouldReceive('verify')
      ->once()
      ->with($documentFile)
      ->andReturnTrue();

    $response = (new DocumentDownloadService($integrity))
      ->download($documentFile);

    $disposition = (string) $response->headers->get(
      'Content-Disposition'
    );

    $this->assertStringNotContainsString("\r", $disposition);
    $this->assertStringNotContainsString("\n", $disposition);
    $this->assertStringContainsString('invoice', $disposition);
  }
}
