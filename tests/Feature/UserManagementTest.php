<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Services\UserManagementService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
  use RefreshDatabase;

  protected UserManagementService $service;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);

    $this->service = app(UserManagementService::class);
  }

  public function test_administrator_can_create_staff_account(): void
  {
    $user = $this->service->create([
      'name' => 'Test Staff',
      'email' => 'staff@example.com',
      'password' => 'Password123!',
      'role' => 'staff',
    ]);

    $this->assertDatabaseHas('users', [
      'id' => $user->id,
      'email' => 'staff@example.com',
      'is_active' => true,
    ]);

    $this->assertTrue($user->hasRole('staff'));

    $this->assertTrue(
      password_verify('Password123!', $user->password)
    );
  }

  public function test_user_cannot_deactivate_own_account(): void
  {
    $user = User::factory()->create([
      'is_active' => true,
    ]);

    $user->assignRole('administrator');

    $this->expectException(AuthorizationException::class);

    $this->service->deactivate($user, $user);
  }

  public function test_last_active_administrator_cannot_be_deactivated(): void
  {
    $actor = User::factory()->create([
      'is_active' => true,
    ]);

    $actor->assignRole('staff');

    $administrator = User::factory()->create([
      'is_active' => true,
    ]);

    $administrator->assignRole('administrator');

    $this->expectException(ValidationException::class);

    $this->service->deactivate($actor, $administrator);
  }

  public function test_administrator_can_be_deactivated_if_another_active_administrator_exists(): void
  {
    $firstAdmin = User::factory()->create([
      'is_active' => true,
    ]);

    $firstAdmin->assignRole('administrator');

    $secondAdmin = User::factory()->create([
      'is_active' => true,
    ]);

    $secondAdmin->assignRole('administrator');

    $this->service->deactivate($firstAdmin, $secondAdmin);

    $this->assertDatabaseHas('users', [
      'id' => $secondAdmin->id,
      'is_active' => false,
    ]);
  }

  public function test_last_active_administrator_cannot_be_demoted(): void
  {
    $actor = User::factory()->create([
      'is_active' => true,
    ]);

    $actor->assignRole('staff');

    $administrator = User::factory()->create([
      'is_active' => true,
    ]);

    $administrator->assignRole('administrator');

    $this->expectException(ValidationException::class);

    $this->service->update($actor, $administrator, [
      'name' => $administrator->name,
      'email' => $administrator->email,
      'password' => '',
      'role' => 'manager',
    ]);
  }

  public function test_inactive_user_can_be_reactivated(): void
  {
    $user = User::factory()->create([
      'is_active' => false,
    ]);

    $user->assignRole('staff');

    $this->service->activate($user);

    $this->assertDatabaseHas('users', [
      'id' => $user->id,
      'is_active' => true,
    ]);
  }

  public function test_user_can_update_profile_without_changing_password(): void
  {
    $actor = User::factory()->create([
      'is_active' => true,
    ]);

    $actor->assignRole('administrator');

    $target = User::factory()->create([
      'is_active' => true,
    ]);

    $target->assignRole('staff');

    $originalPassword = $target->password;

    $this->service->update($actor, $target, [
      'name' => 'Updated Staff',
      'email' => $target->email,
      'password' => '',
      'role' => 'staff',
    ]);

    $target->refresh();

    $this->assertSame('Updated Staff', $target->name);
    $this->assertSame($originalPassword, $target->password);
    $this->assertTrue($target->hasRole('staff'));
  }
}
