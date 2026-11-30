<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractedFieldEvidence extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'extracted_document_data_id',
        'field_path',
        'page_number',
        'quoted_text',
        'bounding_box',
    ];

    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
            'bounding_box' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function extractedDocumentData(): BelongsTo
    {
        return $this->belongsTo(ExtractedDocumentData::class);
    }
}
