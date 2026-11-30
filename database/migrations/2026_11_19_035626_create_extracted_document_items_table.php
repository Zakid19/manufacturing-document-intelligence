<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extracted_document_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('extracted_document_data_id')
                ->constrained('extracted_document_data')
                ->restrictOnDelete();

            $table->unsignedInteger('line_number');

            $table->text('description')->nullable();

            $table->decimal('quantity', 20, 4)->nullable();
            $table->string('unit', 50)->nullable();
            $table->decimal('unit_price', 20, 4)->nullable();
            $table->decimal('line_total', 20, 4)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['extracted_document_data_id', 'line_number'],
                'extracted_items_data_line_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracted_document_items');
    }
};
