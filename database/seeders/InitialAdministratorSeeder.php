<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class InitialAdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('initial-admin.name');
        $email = config('initial-admin.email');
        $password = config('initial-admin.password');

        if (empty($name) || empty($email) || empty($password)) {
            throw new RuntimeException(
                'Initial Administrator credentials are missing. ' .
                    'Please configure INITIAL_ADMIN_NAME, ' .
                    'INITIAL_ADMIN_EMAIL, and INITIAL_ADMIN_PASSWORD in .env.'
            );
        }

        $user = User::firstOrNew([
            'email' => $email,
        ]);

        if (!$user->exists) {
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        $user->forceFill([
            'is_active' => true,
        ]);

        $user->save();

        $user->syncRoles(['administrator']);
    }
}
