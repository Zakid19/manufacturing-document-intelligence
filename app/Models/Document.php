<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_EXTRACTED = 'extracted';
    public const STATUS_NEEDS_CORRECTION = 'needs_correction';
    public const STATUS_READY_FOR_REVIEW = 'ready_for_review';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_PROCESSING_FAILED = 'processing_failed';

    protected $fillable = [
        'document_code',
        'document_type_id',
        'status',
        'uploaded_by',
    ];

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function file(): HasOne
    {
        return $this->hasOne(DocumentFile::class);
    }

    public function processingAttempts(): HasMany
    {
        return $this->hasMany(DocumentProcessingAttempt::class);
    }

    public function extractedData(): HasMany
    {
        return $this->hasMany(ExtractedDocumentData::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class);
    }

    public function duplicateCandidates(): HasMany
    {
        return $this->hasMany(
            DocumentDuplicateCandidate::class,
            'document_id'
        );
    }

    public function verifiedDocuments(): HasMany
    {
        return $this->hasMany(VerifiedDocument::class);
    }

    public function latestProcessingAttempt(): HasOne
    {
        return $this->hasOne(
            DocumentProcessingAttempt::class
        )->latestOfMany();
    }

    public function latestExtraction(): HasOne
    {
        return $this->hasOne(
            ExtractedDocumentData::class
        )->latestOfMany('extraction_version');
    }

    public function latestReview(): HasOne
    {
        return $this->hasOne(
            DocumentReview::class
        )->latestOfMany('review_round');
    }

    public function latestVerifiedDocument(): HasOne
    {
        return $this->hasOne(
            VerifiedDocument::class
        )->latestOfMany('snapshot_version');
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->uploaded_by === (int) $user->id;
    }
}
