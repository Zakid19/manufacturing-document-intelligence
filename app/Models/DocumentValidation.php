<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentValidation extends Model
{
    public $timestamps = false;

    public const STATUS_PASSED = 'passed';
    public const STATUS_WARNING = 'warning';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'extracted_document_data_id',
        'status',
        'summary',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'validated_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function extractedDocumentData(): BelongsTo
    {
        return $this->belongsTo(ExtractedDocumentData::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(DocumentValidationIssue::class);
    }
}
