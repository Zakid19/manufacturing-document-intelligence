<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verified_document_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('verified_document_id')
                ->constrained('verified_documents')
                ->restrictOnDelete();

            $table->unsignedInteger('line_number');

            $table->text('description')->nullable();

            $table->decimal('quantity', 20, 4)->nullable();
            $table->string('unit', 50)->nullable();
            $table->decimal('unit_price', 20, 4)->nullable();
            $table->decimal('line_total', 20, 4)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['verified_document_id', 'line_number'],
                'verified_items_document_line_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verified_document_items');
    }
};
