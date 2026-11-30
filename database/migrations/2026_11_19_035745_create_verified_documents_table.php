<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verified_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('document_id')
                ->constrained('documents')
                ->restrictOnDelete();

            $table->foreignId('document_type_id')
                ->nullable()
                ->constrained('document_types')
                ->restrictOnDelete();

            $table->foreignId('document_approval_id')
                ->unique()
                ->constrained('document_approvals')
                ->restrictOnDelete();

            $table->foreignId('extracted_document_data_id')
                ->constrained('extracted_document_data')
                ->restrictOnDelete();

            $table->unsignedInteger('snapshot_version');

            $table->string('document_number', 150)->nullable();
            $table->date('document_date')->nullable();

            $table->string('supplier_name', 255)->nullable();
            $table->text('supplier_address')->nullable();

            $table->string('buyer_name', 255)->nullable();
            $table->text('buyer_address')->nullable();

            $table->char('currency_code', 3)->nullable();

            $table->decimal('subtotal', 20, 4)->nullable();
            $table->decimal('tax_amount', 20, 4)->nullable();
            $table->decimal('total_amount', 20, 4)->nullable();

            $table->date('due_date')->nullable();
            $table->date('expected_delivery_date')->nullable();

            $table->text('payment_terms')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['document_id', 'snapshot_version'],
                'verified_documents_document_version_unique'
            );

            $table->index('document_number');
            $table->index('document_date');
            $table->index('supplier_name');
            $table->index('buyer_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verified_documents');
    }
};
