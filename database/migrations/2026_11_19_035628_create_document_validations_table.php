<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_validations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('extracted_document_data_id')
                ->constrained('extracted_document_data')
                ->restrictOnDelete();

            $table->string('status', 30);

            $table->json('summary')->nullable();

            $table->timestamp('validated_at')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['extracted_document_data_id', 'status'],
                'document_validations_data_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_validations');
    }
};
