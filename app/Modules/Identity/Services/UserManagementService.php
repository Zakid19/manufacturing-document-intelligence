<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
  public function create(array $data): User
  {
    return DB::transaction(function () use ($data) {
      $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'is_active' => true,
      ]);

      $user->assignRole($data['role']);

      return $user->load('roles');
    });
  }

  public function update(User $actor, User $target, array $data): User
  {
    return DB::transaction(function () use ($actor, $target, $data) {
      $activeAdministrators = $this->lockActiveAdministrators();

      $target = User::query()
        ->lockForUpdate()
        ->findOrFail($target->id);

      $requestedRole = $data['role'];

      if (
        $actor->is($target) &&
        ! $target->hasRole($requestedRole)
      ) {
        throw ValidationException::withMessages([
          'role' => 'You cannot change your own role.',
        ]);
      }

      if (
        $target->is_active &&
        $target->hasRole('administrator') &&
        $requestedRole !== 'administrator'
      ) {
        $this->ensureAnotherActiveAdministratorExists(
          $target,
          $activeAdministrators
        );
      }

      $target->name = $data['name'];
      $target->email = $data['email'];

      if (! empty($data['password'])) {
        $target->password = Hash::make($data['password']);
      }

      $target->save();
      $target->syncRoles([$requestedRole]);

      return $target->load('roles');
    });
  }

  public function deactivate(User $actor, User $target): User
  {
    return DB::transaction(function () use ($actor, $target) {
      $activeAdministrators = $this->lockActiveAdministrators();

      $target = User::query()
        ->lockForUpdate()
        ->findOrFail($target->id);

      if ($actor->is($target)) {
        throw new AuthorizationException(
          'You cannot deactivate your own account.'
        );
      }

      if (! $target->is_active) {
        throw ValidationException::withMessages([
          'user' => 'This account is already inactive.',
        ]);
      }

      if ($target->hasRole('administrator')) {
        $this->ensureAnotherActiveAdministratorExists(
          $target,
          $activeAdministrators
        );
      }

      $target->is_active = false;
      $target->save();

      return $target;
    });
  }

  public function activate(User $target): User
  {
    return DB::transaction(function () use ($target) {
      $target = User::query()
        ->lockForUpdate()
        ->findOrFail($target->id);

      if ($target->is_active) {
        throw ValidationException::withMessages([
          'user' => 'This account is already active.',
        ]);
      }

      $target->is_active = true;
      $target->save();

      return $target;
    });
  }

  private function lockActiveAdministrators(): Collection
  {
    return User::query()
      ->where('is_active', true)
      ->role('administrator', 'web')
      ->orderBy('id')
      ->lockForUpdate()
      ->get();
  }

  private function ensureAnotherActiveAdministratorExists(
    User $target,
    Collection $activeAdministrators
  ): void {
    $anotherAdministratorExists = $activeAdministrators
      ->contains(
        fn(User $administrator) =>
        $administrator->id !== $target->id
      );

    if (! $anotherAdministratorExists) {
      throw ValidationException::withMessages([
        'user' => 'The last active administrator cannot be deactivated or demoted.',
      ]);
    }
  }
}
