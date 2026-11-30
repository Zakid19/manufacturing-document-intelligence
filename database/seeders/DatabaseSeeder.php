<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccessControlSeeder::class,
            InitialAdministratorSeeder::class,
            DemoAccountSeeder::class,
            DocumentTypeSeeder::class,
            DocumentClassificationPromptSeeder::class,
            DocumentInformationExtractionPromptSeeder::class,
        ]);
    }
}
