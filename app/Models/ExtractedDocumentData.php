<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExtractedDocumentData extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'document_id',
        'processing_attempt_id',
        'based_on_extraction_id',
        'created_by',
        'extraction_version',
        'extraction_source',
        'document_number',
        'document_date',
        'supplier_name',
        'supplier_address',
        'buyer_name',
        'buyer_address',
        'currency_code',
        'subtotal',
        'tax_amount',
        'total_amount',
        'due_date',
        'expected_delivery_date',
        'payment_terms',
        'extraction_data',
    ];

    protected function casts(): array
    {
        return [
            'extraction_version' => 'integer',
            'document_date' => 'date',
            'due_date' => 'date',
            'expected_delivery_date' => 'date',
            'subtotal' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'total_amount' => 'decimal:4',
            'extraction_data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function processingAttempt(): BelongsTo
    {
        return $this->belongsTo(
            DocumentProcessingAttempt::class,
            'processing_attempt_id'
        );
    }

    public function basedOnExtraction(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'based_on_extraction_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'based_on_extraction_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExtractedDocumentItem::class);
    }

    public function fieldEvidence(): HasMany
    {
        return $this->hasMany(ExtractedFieldEvidence::class);
    }

    public function validations(): HasMany
    {
        return $this->hasMany(DocumentValidation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class);
    }

    public function verifiedDocuments(): HasMany
    {
        return $this->hasMany(VerifiedDocument::class);
    }
}
