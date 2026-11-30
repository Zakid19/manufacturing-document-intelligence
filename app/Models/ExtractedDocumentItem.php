<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractedDocumentItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'extracted_document_data_id',
        'line_number',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'line_total' => 'decimal:4',
            'created_at' => 'datetime',
        ];
    }

    public function extractedDocumentData(): BelongsTo
    {
        return $this->belongsTo(ExtractedDocumentData::class);
    }
}
