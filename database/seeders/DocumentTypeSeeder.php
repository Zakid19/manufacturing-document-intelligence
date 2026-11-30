<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        DocumentType::firstOrCreate(
            ['code' => 'COMMERCIAL_INVOICE'],
            [
                'name' => 'Commercial Invoice',
                'description' => 'Commercial invoice document containing transaction, seller, buyer, and financial information.',
                'is_active' => true,
            ]
        );

        DocumentType::firstOrCreate(
            ['code' => 'PURCHASE_ORDER'],
            [
                'name' => 'Purchase Order',
                'description' => 'Purchase order document containing buyer, supplier, order, and item information.',
                'is_active' => true,
            ]
        );
    }
}
