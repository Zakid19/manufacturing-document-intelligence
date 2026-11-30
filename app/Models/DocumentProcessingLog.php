<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentProcessingLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'processing_attempt_id',
        'stage',
        'status',
        'message',
        'raw_response',
        'metadata',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function processingAttempt(): BelongsTo
    {
        return $this->belongsTo(DocumentProcessingAttempt::class);
    }
}
