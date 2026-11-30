<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
  use RefreshDatabase;

  protected function setUp(): void
  {
    parent::setUp();

    $this->seed(AccessControlSeeder::class);
  }

  public function test_guest_cannot_access_dashboard(): void
  {
    $this->get(route('dashboard'))
      ->assertRedirect(route('login'));
  }

  public function test_active_staff_can_access_dashboard(): void
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    $this->actingAs($staff)
      ->get(route('dashboard'))
      ->assertOk();
  }

  public function test_inactive_user_cannot_access_dashboard(): void
  {
    $user = User::factory()->create([
      'is_active' => false,
    ]);

    $user->assignRole('staff');

    $this->actingAs($user)
      ->get(route('dashboard'))
      ->assertRedirect(route('login'));
  }

  public function test_staff_cannot_access_user_management(): void
  {
    $staff = User::factory()->create([
      'is_active' => true,
    ]);

    $staff->assignRole('staff');

    $this->actingAs($staff)
      ->get(route('users.index'))
      ->assertForbidden();
  }

  public function test_administrator_can_access_user_management(): void
  {
    $admin = User::factory()->create([
      'is_active' => true,
    ]);

    $admin->assignRole('administrator');

    $this->actingAs($admin)
      ->get(route('users.index'))
      ->assertOk();
  }

  public function test_inactive_user_cannot_login(): void
  {
    $user = User::factory()->create([
      'is_active' => false,
      'password' => bcrypt('Password123!'),
    ]);

    $user->assignRole('staff');

    $this->post(route('login'), [
      'email' => $user->email,
      'password' => 'Password123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
  }
}
