<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_files', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')
                ->unique()
                ->constrained('documents')
                ->restrictOnDelete();

            $table->string('original_filename', 255);
            $table->string('storage_disk', 50)->default('local');
            $table->string('storage_path', 500);
            $table->string('mime_type', 100);
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256_hash', 64);

            $table->timestamp('uploaded_at');

            $table->timestamps();

            $table->index('sha256_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_files');
    }
};
