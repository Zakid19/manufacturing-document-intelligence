<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processing_attempt_prompts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('processing_attempt_id')
                ->constrained('document_processing_attempts')
                ->restrictOnDelete();

            $table->foreignId('ai_prompt_version_id')
                ->constrained('ai_prompt_versions')
                ->restrictOnDelete();

            $table->string('stage', 50);

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['processing_attempt_id', 'stage'],
                'attempt_prompts_attempt_stage_unique'
            );

            $table->index('ai_prompt_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processing_attempt_prompts');
    }
};
