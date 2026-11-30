<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_prompt_versions', function (Blueprint $table) {
            $table->id();

            $table->string('prompt_key', 100);
            $table->unsignedInteger('version');

            $table->longText('system_prompt');
            $table->longText('user_prompt_template');

            $table->json('output_schema')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['prompt_key', 'version'],
                'ai_prompt_versions_key_version_unique'
            );

            $table->index('prompt_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_prompt_versions');
    }
};
