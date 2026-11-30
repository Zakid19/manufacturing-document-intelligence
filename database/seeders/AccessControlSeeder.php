<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard.view',

            'users.view',
            'users.create',
            'users.update',
            'users.deactivate',

            'documents.view_own',
            'documents.view_all',
            'documents.upload',
            'documents.update_own',
            'documents.update_all',
            'documents.delete',
            'documents.process_own',
            'documents.process_all',

            'document_types.manage',

            'extraction.view_own',
            'extraction.view_all',
            'extraction.correct_own',
            'extraction.correct_all',

            'reviews.view_own',
            'reviews.view_all',
            'reviews.submit',
            'reviews.assign',
            'reviews.approve',
            'reviews.reject',

            'reports.view',
            'reports.export',

            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $administrator = Role::findOrCreate('administrator', 'web');
        $staff = Role::findOrCreate('staff', 'web');
        $manager = Role::findOrCreate('manager', 'web');

        $administrator->syncPermissions([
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
        ]);

        $staff->syncPermissions([
            'dashboard.view',

            'documents.view_own',
            'documents.upload',
            'documents.update_own',
            'documents.process_own',

            'extraction.view_own',
            'extraction.correct_own',

            'reviews.view_own',
            'reviews.submit',
        ]);

        $manager->syncPermissions([
            'dashboard.view',

            'documents.view_all',

            'extraction.view_all',

            'reviews.view_all',
            'reviews.assign',
            'reviews.approve',
            'reviews.reject',

            'reports.view',
            'reports.export',
        ]);
    }
}
