<?php

namespace Tests\Feature\Documents;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\User;
use App\Modules\Documents\Services\PdfDocumentValidator;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentFeatureTest extends TestCase
{
  use RefreshDatabase;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);
  }

  public function test_guest_is_redirected_to_login_when_opening_document_list(): void
  {
    $this->get(route('documents.index'))
      ->assertRedirect(route('login'));
  }

  public function test_staff_can_upload_a_valid_pdf_document(): void
  {
    Storage::fake('private_documents');

    config([
      'document-storage.disk' => 'private_documents',
      'document-storage.directory' => 'documents',
    ]);

    $staff = $this->createStaff();
    $documentType = $this->createDocumentType();

    $this->mock(PdfDocumentValidator::class, function ($mock): void {
      $mock->shouldReceive('isReadable')
        ->once()
        ->andReturn(true);
    });

    $response = $this->actingAs($staff)->post(route('documents.store'), [
      'document_type_id' => $documentType->id,
      'file' => UploadedFile::fake()->create(
        'purchase-order.pdf',
        128,
        'application/pdf'
      ),
    ]);

    $response
      ->assertRedirect(route('documents.create'))
      ->assertSessionHas('uploaded_document_id');

    $document = Document::query()
      ->with('file')
      ->firstOrFail();

    $this->assertSame($staff->id, $document->uploaded_by);
    $this->assertSame($documentType->id, $document->document_type_id);
    $this->assertSame(Document::STATUS_UPLOADED, $document->status);
    $this->assertSame('purchase-order.pdf', $document->file->original_filename);

    Storage::disk('private_documents')
      ->assertExists($document->file->storage_path);

    $this->assertDatabaseHas('audit_logs', [
      'event' => 'document.uploaded',
      'subject_type' => Document::class,
      'subject_id' => $document->id,
      'actor_id' => $staff->id,
    ]);
  }

  public function test_upload_rejects_a_non_pdf_file(): void
  {
    Storage::fake('private_documents');

    $staff = $this->createStaff();
    $documentType = $this->createDocumentType();

    $response = $this->actingAs($staff)
      ->from(route('documents.create'))
      ->post(route('documents.store'), [
        'document_type_id' => $documentType->id,
        'file' => UploadedFile::fake()->create(
          'notes.txt',
          10,
          'text/plain'
        ),
      ]);

    $response
      ->assertRedirect(route('documents.create'))
      ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
    $this->assertDatabaseCount('document_files', 0);
  }

  public function test_upload_rejects_an_inactive_document_type(): void
  {
    Storage::fake('private_documents');

    $staff = $this->createStaff();
    $inactiveType = $this->createDocumentType(false);

    $this->mock(PdfDocumentValidator::class, function ($mock): void {
      $mock->shouldReceive('isReadable')
        ->once()
        ->andReturn(true);
    });

    $response = $this->actingAs($staff)
      ->from(route('documents.create'))
      ->post(route('documents.store'), [
        'document_type_id' => $inactiveType->id,
        'file' => UploadedFile::fake()->create(
          'inactive-type.pdf',
          128,
          'application/pdf'
        ),
      ]);

    $response
      ->assertRedirect(route('documents.create'))
      ->assertSessionHasErrors('document_type_id');

    $this->assertDatabaseCount('documents', 0);
    $this->assertDatabaseCount('document_files', 0);
  }

  public function test_staff_document_list_is_scoped_to_their_documents_and_applies_status_filter(): void
  {
    $staff = $this->createStaff();
    $otherStaff = $this->createStaff();
    $documentType = $this->createDocumentType();

    $ownApprovedDocument = $this->createDocument(
      $staff,
      $documentType,
      'DOC-OWN-APPROVED',
      Document::STATUS_APPROVED
    );

    $this->createDocument(
      $staff,
      $documentType,
      'DOC-OWN-UPLOADED',
      Document::STATUS_UPLOADED
    );

    $this->createDocument(
      $otherStaff,
      $documentType,
      'DOC-OTHER-APPROVED',
      Document::STATUS_APPROVED
    );

    $response = $this->actingAs($staff)
      ->get(route('documents.index', [
        'status' => Document::STATUS_APPROVED,
      ]));

    $response->assertOk();
    $response->assertSee($ownApprovedDocument->document_code);
    $response->assertDontSee('DOC-OWN-UPLOADED');
    $response->assertDontSee('DOC-OTHER-APPROVED');
  }

  public function test_staff_can_retrieve_processing_status_for_their_document(): void
  {
    $staff = $this->createStaff();
    $documentType = $this->createDocumentType();

    $document = $this->createDocument(
      $staff,
      $documentType,
      'DOC-STATUS-001',
      Document::STATUS_UPLOADED
    );

    $response = $this->actingAs($staff)
      ->getJson(route('documents.processing-status', $document));

    $response
      ->assertOk()
      ->assertJsonPath('document_status', Document::STATUS_UPLOADED)
      ->assertJsonPath('attempt', null)
      ->assertJsonStructure(['checked_at']);
  }

  private function createStaff(): User
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    return $staff;
  }

  private function createDocumentType(bool $isActive = true): DocumentType
  {
    return DocumentType::query()->create([
      'code' => 'TYPE-' . fake()->unique()->numerify('####'),
      'name' => 'Test Document Type',
      'is_active' => $isActive,
    ]);
  }

  private function createDocument(
    User $user,
    DocumentType $documentType,
    string $documentCode,
    string $status
  ): Document {
    return Document::query()->create([
      'document_code' => $documentCode,
      'document_type_id' => $documentType->id,
      'status' => $status,
      'uploaded_by' => $user->id,
    ]);
  }
}
