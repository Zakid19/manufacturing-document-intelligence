<?php

namespace Tests\Feature\Authorization;

use App\Models\Document;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
  use RefreshDatabase;

  protected User $administrator;
  protected User $staff;
  protected User $manager;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);

    $this->administrator = $this->createUserWithRole('administrator');
    $this->staff = $this->createUserWithRole('staff');
    $this->manager = $this->createUserWithRole('manager');
  }

  public function test_access_control_seeder_assigns_the_expected_role_permissions(): void
  {
    $administratorPermissions = [
      'dashboard.view',
      'users.view',
      'users.create',
      'users.update',
      'users.deactivate',
      'documents.view_all',
      'documents.delete',
      'document_types.manage',
      'extraction.view_all',
      'reviews.view_all',
      'reports.view',
      'reports.export',
      'audit.view',
    ];

    $staffPermissions = [
      'dashboard.view',
      'documents.view_own',
      'documents.upload',
      'documents.update_own',
      'documents.process_own',
      'extraction.view_own',
      'extraction.correct_own',
      'reviews.view_own',
      'reviews.submit',
    ];

    $managerPermissions = [
      'dashboard.view',
      'documents.view_all',
      'extraction.view_all',
      'reviews.view_all',
      'reviews.assign',
      'reviews.approve',
      'reviews.reject',
      'reports.view',
      'reports.export',
    ];

    foreach ($administratorPermissions as $permission) {
      $this->assertTrue(
        $this->administrator->hasPermissionTo($permission),
        "Administrator should have [{$permission}]."
      );
    }

    foreach ($staffPermissions as $permission) {
      $this->assertTrue(
        $this->staff->hasPermissionTo($permission),
        "Staff should have [{$permission}]."
      );
    }

    foreach ($managerPermissions as $permission) {
      $this->assertTrue(
        $this->manager->hasPermissionTo($permission),
        "Manager should have [{$permission}]."
      );
    }

    $this->assertFalse($this->staff->can('users.view'));
    $this->assertFalse($this->staff->can('reviews.approve'));
    $this->assertFalse($this->manager->can('users.view'));
    $this->assertFalse($this->manager->can('audit.view'));
    $this->assertFalse($this->administrator->can('reviews.approve'));
    $this->assertFalse($this->administrator->can('documents.upload'));
  }

  public function test_staff_can_only_view_update_process_and_correct_their_own_documents(): void
  {
    $ownDocument = new Document([
      'uploaded_by' => $this->staff->id,
    ]);

    $otherDocument = new Document([
      'uploaded_by' => User::factory()->create()->id,
    ]);

    $this->assertTrue(Gate::forUser($this->staff)->allows('viewAny', Document::class));

    $this->assertTrue(Gate::forUser($this->staff)->allows('view', $ownDocument));
    $this->assertFalse(Gate::forUser($this->staff)->allows('view', $otherDocument));

    $this->assertTrue(Gate::forUser($this->staff)->allows('update', $ownDocument));
    $this->assertFalse(Gate::forUser($this->staff)->allows('update', $otherDocument));

    $this->assertTrue(Gate::forUser($this->staff)->allows('process', $ownDocument));
    $this->assertFalse(Gate::forUser($this->staff)->allows('process', $otherDocument));

    $this->assertTrue(
      Gate::forUser($this->staff)->allows('viewExtraction', $ownDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->staff)->allows('viewExtraction', $otherDocument)
    );

    $this->assertTrue(
      Gate::forUser($this->staff)->allows('correctExtraction', $ownDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->staff)->allows('correctExtraction', $otherDocument)
    );

    $this->assertTrue(
      Gate::forUser($this->staff)->allows('submitForReview', $ownDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->staff)->allows('submitForReview', $otherDocument)
    );

    $this->assertFalse(Gate::forUser($this->staff)->allows('delete', $ownDocument));
    $this->assertTrue(
      Gate::forUser($this->staff)->allows('create', Document::class),
      'Staff should be allowed to create/upload documents because the role has documents.upload.'
    );
  }

  public function test_administrator_can_view_all_documents_but_cannot_upload_process_or_correct_them(): void
  {
    $staffDocument = new Document([
      'uploaded_by' => $this->staff->id,
    ]);

    $managerDocument = new Document([
      'uploaded_by' => $this->manager->id,
    ]);

    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('viewAny', Document::class)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('view', $staffDocument)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('view', $managerDocument)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('viewExtraction', $staffDocument)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('delete', $staffDocument)
    );

    $this->assertFalse(
      Gate::forUser($this->administrator)->allows('create', Document::class)
    );
    $this->assertFalse(
      Gate::forUser($this->administrator)->allows('update', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->administrator)->allows('process', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->administrator)->allows('correctExtraction', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->administrator)->allows('submitForReview', $staffDocument)
    );
  }

  public function test_manager_can_view_all_documents_and_review_permissions_without_document_edit_permissions(): void
  {
    $staffDocument = new Document([
      'uploaded_by' => $this->staff->id,
    ]);

    $this->assertTrue(
      Gate::forUser($this->manager)->allows('viewAny', Document::class)
    );
    $this->assertTrue(
      Gate::forUser($this->manager)->allows('view', $staffDocument)
    );
    $this->assertTrue(
      Gate::forUser($this->manager)->allows('viewExtraction', $staffDocument)
    );

    $this->assertFalse(
      Gate::forUser($this->manager)->allows('create', Document::class)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('update', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('delete', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('process', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('correctExtraction', $staffDocument)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('submitForReview', $staffDocument)
    );

    $this->assertTrue($this->manager->can('reviews.view_all'));
    $this->assertTrue($this->manager->can('reviews.assign'));
    $this->assertTrue($this->manager->can('reviews.approve'));
    $this->assertTrue($this->manager->can('reviews.reject'));
    $this->assertTrue($this->manager->can('reports.view'));
    $this->assertTrue($this->manager->can('reports.export'));
  }

  public function test_user_management_is_restricted_and_users_cannot_deactivate_themselves(): void
  {
    $targetUser = User::factory()->create();

    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('viewAny', User::class)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('view', $targetUser)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('create', User::class)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('update', $targetUser)
    );
    $this->assertTrue(
      Gate::forUser($this->administrator)->allows('deactivate', $targetUser)
    );
    $this->assertFalse(
      Gate::forUser($this->administrator)->allows('deactivate', $this->administrator)
    );

    $this->assertFalse(
      Gate::forUser($this->staff)->allows('viewAny', User::class)
    );
    $this->assertFalse(
      Gate::forUser($this->staff)->allows('create', User::class)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('viewAny', User::class)
    );
    $this->assertFalse(
      Gate::forUser($this->manager)->allows('update', $targetUser)
    );
  }

  public function test_staff_is_blocked_from_administrator_and_manager_only_sections(): void
  {
    $this->actingAs($this->staff);

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('document-types.index'))->assertForbidden();
    $this->get(route('reviews.index'))->assertForbidden();
    $this->get(route('reports.index'))->assertForbidden();
    $this->get(route('audit-logs.index'))->assertForbidden();
  }

  public function test_manager_cannot_access_user_management_document_type_management_or_audit_logs(): void
  {
    $this->actingAs($this->manager);

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('document-types.index'))->assertForbidden();
    $this->get(route('audit-logs.index'))->assertForbidden();
  }

  private function createUserWithRole(string $role): User
  {
    $user = User::factory()->create([
      'is_active' => true,
    ]);

    $user->assignRole($role);

    return $user;
  }
}
