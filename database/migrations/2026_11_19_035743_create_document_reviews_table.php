<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->foreignId('extracted_document_data_id')
                ->constrained('extracted_document_data')
                ->restrictOnDelete();

            $table->unsignedInteger('review_round');

            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('assigned_to')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('status', 30)->default('pending');

            $table->timestamp('submitted_at');

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['document_id', 'review_round'],
                'document_reviews_document_round_unique'
            );

            $table->index('status');
            $table->index('assigned_to');
            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_reviews');
    }
};
