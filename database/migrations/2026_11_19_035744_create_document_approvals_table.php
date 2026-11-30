<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_approvals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_review_id')
                ->unique()
                ->constrained('document_reviews')
                ->restrictOnDelete();

            $table->foreignId('reviewer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('decision', 30);

            $table->text('reason')->nullable();

            $table->timestamp('decided_at');

            $table->timestamp('created_at')->useCurrent();

            $table->index('decision');
            $table->index('reviewer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_approvals');
    }
};
