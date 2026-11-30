<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_processing_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->foreignId('classified_document_type_id')
                ->nullable()
                ->constrained('document_types')
                ->restrictOnDelete();

            $table->unsignedInteger('attempt_number');

            $table->string('idempotency_key', 100)->unique();

            $table->string('provider', 50);
            $table->string('model_name', 100)->nullable();

            $table->string('status', 30)->default('queued');

            $table->decimal('classification_confidence', 5, 4)->nullable();

            $table->json('classification_result')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->string('error_code', 100)->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->unique(
                ['document_id', 'attempt_number'],
                'processing_attempts_document_number_unique'
            );

            $table->index('status');
            $table->index(['document_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_processing_attempts');
    }
};
