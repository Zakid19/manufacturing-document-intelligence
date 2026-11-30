<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_validation_issues', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_validation_id')
                ->constrained('document_validations')
                ->restrictOnDelete();

            $table->string('field_path', 255)->nullable();

            $table->string('severity', 20);

            $table->string('issue_code', 100);

            $table->text('message');

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['document_validation_id', 'severity'],
                'validation_issues_validation_severity_index'
            );

            $table->index('issue_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_validation_issues');
    }
};
