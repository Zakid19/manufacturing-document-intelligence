<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function processingAttempts(): HasMany
    {
        return $this->hasMany(
            DocumentProcessingAttempt::class,
            'classified_document_type_id'
        );
    }

    public function verifiedDocuments(): HasMany
    {
        return $this->hasMany(VerifiedDocument::class);
    }
}
