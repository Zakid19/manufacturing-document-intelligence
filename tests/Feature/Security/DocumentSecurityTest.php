<?php

namespace Tests\Feature\Security;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\DocumentTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DocumentSecurityTest extends TestCase
{
  use RefreshDatabase;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);
    $this->seed(DocumentTypeSeeder::class);
  }

  public function test_guest_cannot_access_protected_document_endpoints(): void
  {
    $owner = $this->createStaff();
    $document = $this->createDocument($owner);

    $this->get(route('documents.create'))
      ->assertRedirect(route('login'));

    $this->get(route('documents.show', $document))
      ->assertRedirect(route('login'));

    $this->get(route('documents.preview', $document))
      ->assertRedirect(route('login'));

    $this->get(route('documents.download', $document))
      ->assertRedirect(route('login'));
  }

  public function test_staff_cannot_view_another_staffs_document(): void
  {
    $owner = $this->createStaff();
    $otherStaff = $this->createStaff();
    $document = $this->createDocument($owner);

    $this->actingAs($otherStaff)
      ->get(route('documents.show', $document))
      ->assertForbidden();
  }

  public function test_staff_cannot_preview_or_download_another_staffs_document(): void
  {
    $owner = $this->createStaff();
    $otherStaff = $this->createStaff();
    $document = $this->createDocument($owner);

    $this->actingAs($otherStaff);

    $this->get(route('documents.preview', $document))
      ->assertForbidden();

    $this->get(route('documents.download', $document))
      ->assertForbidden();
  }

  public function test_upload_rejects_non_pdf_file(): void
  {
    $staff = $this->createStaff();
    $documentType = DocumentType::query()
      ->where('code', 'COMMERCIAL_INVOICE')
      ->firstOrFail();

    $this->actingAs($staff)
      ->from(route('documents.create'))
      ->post(route('documents.store'), [
        'document_type_id' => $documentType->id,
        'file' => UploadedFile::fake()->create(
          'not-a-pdf.txt',
          10,
          'text/plain'
        ),
      ])
      ->assertRedirect(route('documents.create'))
      ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
  }

  public function test_upload_rejects_file_larger_than_configured_limit(): void
  {
    $staff = $this->createStaff();
    $documentType = DocumentType::query()
      ->where('code', 'COMMERCIAL_INVOICE')
      ->firstOrFail();

    config([
      'document-storage.max_file_size_kb' => 10,
    ]);

    $this->actingAs($staff)
      ->from(route('documents.create'))
      ->post(route('documents.store'), [
        'document_type_id' => $documentType->id,
        'file' => UploadedFile::fake()->create(
          'oversized.pdf',
          11,
          'application/pdf'
        ),
      ])
      ->assertRedirect(route('documents.create'))
      ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
  }

  public function test_upload_rejects_inactive_document_type(): void
  {
    $staff = $this->createStaff();
    $documentType = DocumentType::query()
      ->where('code', 'COMMERCIAL_INVOICE')
      ->firstOrFail();

    $documentType->update(['is_active' => false]);

    $this->actingAs($staff)
      ->from(route('documents.create'))
      ->post(route('documents.store'), [
        'document_type_id' => $documentType->id,
        'file' => UploadedFile::fake()->create(
          'invoice.pdf',
          10,
          'application/pdf'
        ),
      ])
      ->assertRedirect(route('documents.create'))
      ->assertSessionHasErrors('document_type_id');

    $this->assertDatabaseCount('documents', 0);
  }

  private function createStaff(): User
  {
    $user = User::factory()->create([
      'is_active' => true,
    ]);

    $user->assignRole('staff');

    return $user;
  }

  private function createDocument(User $owner): Document
  {
    $documentType = DocumentType::query()
      ->where('code', 'COMMERCIAL_INVOICE')
      ->firstOrFail();

    return Document::query()->create([
      'document_code' => 'DOC-SEC-' . fake()->unique()->bothify('######'),
      'document_type_id' => $documentType->id,
      'status' => Document::STATUS_UPLOADED,
      'uploaded_by' => $owner->id,
    ]);
  }
}
