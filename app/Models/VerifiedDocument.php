<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerifiedDocument extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'document_id',
        'document_type_id',
        'document_approval_id',
        'extracted_document_data_id',
        'snapshot_version',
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
    ];

    protected function casts(): array
    {
        return [
            'snapshot_version' => 'integer',
            'document_date' => 'date',
            'due_date' => 'date',
            'expected_delivery_date' => 'date',
            'subtotal' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'total_amount' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function approval(): BelongsTo
    {
        return $this->belongsTo(
            DocumentApproval::class,
            'document_approval_id'
        );
    }

    public function extractedDocumentData(): BelongsTo
    {
        return $this->belongsTo(ExtractedDocumentData::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(VerifiedDocumentItem::class);
    }
}
