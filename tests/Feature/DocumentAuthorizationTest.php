<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Modules\Documents\Services\DocumentAccessService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentAuthorizationTest extends TestCase
{
  use RefreshDatabase;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);
  }

  public function test_staff_can_view_own_document(): void
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    $document = new Document();
    $document->uploaded_by = $staff->id;

    $this->assertTrue(
      $staff->can('view', $document)
    );
  }

  public function test_staff_cannot_view_another_users_document(): void
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    $otherUser = User::factory()->create([
      'is_active' => true,
    ]);

    $document = new Document();
    $document->uploaded_by = $otherUser->id;

    $this->assertFalse(
      $staff->can('view', $document)
    );
  }

  public function test_manager_can_view_all_documents(): void
  {
    $manager = User::factory()->create([
      'is_active' => true,
    ]);

    $manager->assignRole('manager');

    $document = new Document();
    $document->uploaded_by = 999999;

    $this->assertTrue(
      $manager->can('view', $document)
    );
  }

  public function test_staff_document_query_is_scoped_to_owner(): void
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    $service = app(DocumentAccessService::class);

    $query = $service->queryVisibleTo($staff);

    $this->assertContains(
      $staff->id,
      $query->getBindings()
    );

    $this->assertStringContainsString(
      'uploaded_by',
      $query->toSql()
    );
  }

  public function test_manager_document_query_is_not_scoped_to_owner(): void
  {
    $manager = User::factory()->create([
      'is_active' => true,
    ]);

    $manager->assignRole('manager');

    $service = app(DocumentAccessService::class);

    $query = $service->queryVisibleTo($manager);

    $this->assertStringNotContainsString(
      'uploaded_by',
      $query->toSql()
    );
  }

  public function test_user_without_document_permission_cannot_access_document_query(): void
  {
    $user = User::factory()->create([
      'is_active' => true,
    ]);

    $this->expectException(
      \Illuminate\Auth\Access\AuthorizationException::class
    );

    app(DocumentAccessService::class)
      ->queryVisibleTo($user);
  }

  public function test_staff_can_create_documents_but_administrator_cannot(): void
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    $administrator = User::factory()->create([
      'is_active' => true,
    ]);

    $administrator->assignRole('administrator');

    $this->assertTrue(
      $staff->can('create', Document::class)
    );

    $this->assertFalse(
      $administrator->can('create', Document::class)
    );
  }
}
