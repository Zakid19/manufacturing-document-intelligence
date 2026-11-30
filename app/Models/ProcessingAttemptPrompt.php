<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessingAttemptPrompt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'processing_attempt_id',
        'ai_prompt_version_id',
        'stage',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function processingAttempt(): BelongsTo
    {
        return $this->belongsTo(DocumentProcessingAttempt::class);
    }

    public function promptVersion(): BelongsTo
    {
        return $this->belongsTo(AiPromptVersion::class, 'ai_prompt_version_id');
    }
}
