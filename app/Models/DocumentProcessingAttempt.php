<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DocumentProcessingAttempt extends Model
{
    use HasFactory;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'document_id',
        'classified_document_type_id',
        'attempt_number',
        'idempotency_key',
        'provider',
        'model_name',
        'status',
        'classification_confidence',
        'classification_result',
        'started_at',
        'completed_at',
        'error_code',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'classification_confidence' => 'decimal:4',
            'classification_result' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function classifiedDocumentType(): BelongsTo
    {
        return $this->belongsTo(
            DocumentType::class,
            'classified_document_type_id'
        );
    }

    public function prompts(): HasMany
    {
        return $this->hasMany(
            ProcessingAttemptPrompt::class,
            'processing_attempt_id'
        );
    }

    public function logs(): HasMany
    {
        return $this->hasMany(
            DocumentProcessingLog::class,
            'processing_attempt_id'
        );
    }

    public function extractedData(): HasOne
    {
        return $this->hasOne(
            ExtractedDocumentData::class,
            'processing_attempt_id'
        );
    }
}
