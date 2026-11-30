<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extracted_field_evidence', function (Blueprint $table) {
            $table->id();

            $table->foreignId('extracted_document_data_id')
                ->constrained('extracted_document_data')
                ->restrictOnDelete();

            $table->string('field_path', 255);

            $table->unsignedInteger('page_number')->nullable();

            $table->text('quoted_text')->nullable();

            $table->json('bounding_box')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['extracted_document_data_id', 'field_path'],
                'field_evidence_data_path_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracted_field_evidence');
    }
};
