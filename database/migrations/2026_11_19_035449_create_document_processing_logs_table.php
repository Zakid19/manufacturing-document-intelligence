<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_processing_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('processing_attempt_id')
                ->constrained('document_processing_attempts')
                ->restrictOnDelete();

            $table->string('stage', 50);
            $table->string('status', 30);

            $table->text('message')->nullable();

            $table->longText('raw_response')->nullable();

            $table->json('metadata')->nullable();

            $table->unsignedBigInteger('duration_ms')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['processing_attempt_id', 'created_at'],
                'processing_logs_attempt_created_index'
            );

            $table->index('stage');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_processing_logs');
    }
};
