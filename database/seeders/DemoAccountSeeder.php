<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (!config('demo.enabled')) {
            return;
        }

        $accounts = config('demo.accounts');

        $initialAdminEmail = config('initial-admin.email');

        foreach ($accounts as $account) {
            if (
                empty($account['email']) ||
                empty($account['password'])
            ) {
                throw new RuntimeException(
                    'Demo account credentials are incomplete. ' .
                        'Please configure all DEMO_* variables in .env.'
                );
            }

            if (
                $account['role'] === 'administrator' &&
                $account['email'] === $initialAdminEmail
            ) {
                throw new RuntimeException(
                    'Demo Administrator must use a different email ' .
                        'from the initial system administrator.'
                );
            }
        }

        $emails = array_column($accounts, 'email');

        if (count($emails) !== count(array_unique($emails))) {
            throw new RuntimeException(
                'Each demo account must have a unique email address.'
            );
        }

        foreach ($accounts as $account) {
            $user = User::firstOrNew([
                'email' => $account['email'],
            ]);

            if (!$user->exists) {
                $user->forceFill([
                    'name' => $account['name'],
                    'password' => $account['password'],
                ]);
            }

            $user->forceFill([
                'is_active' => true,
            ]);

            $user->save();

            $user->syncRoles([$account['role']]);
        }

        $this->command?->info(
            'Demo Administrator, Staff, and Manager accounts are ready.'
        );
    }
}
