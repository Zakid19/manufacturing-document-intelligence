<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiPromptVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'prompt_key',
        'version',
        'system_prompt',
        'user_prompt_template',
        'output_schema',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'output_schema' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function processingAttemptPrompts(): HasMany
    {
        return $this->hasMany(ProcessingAttemptPrompt::class);
    }
}
