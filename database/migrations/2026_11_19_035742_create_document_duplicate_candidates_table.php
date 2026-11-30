<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_duplicate_candidates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->foreignId('candidate_document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->string('match_type', 30);

            $table->json('match_reason')->nullable();

            $table->string('status', 30)->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['document_id', 'candidate_document_id'],
                'duplicate_candidates_pair_unique'
            );

            $table->index('status');
            $table->index('match_type');
        });

        DB::statement(
            'ALTER TABLE document_duplicate_candidates
             ADD CONSTRAINT duplicate_candidates_pair_check
             CHECK (document_id < candidate_document_id)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('document_duplicate_candidates');
    }
};
