<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    public function createdPromptVersions(): HasMany
    {
        return $this->hasMany(AiPromptVersion::class, 'created_by');
    }

    public function correctedExtractions(): HasMany
    {
        return $this->hasMany(ExtractedDocumentData::class, 'created_by');
    }

    public function assignedReviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class, 'assigned_to');
    }

    public function submittedReviews(): HasMany
    {
        return $this->hasMany(DocumentReview::class, 'submitted_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(DocumentApproval::class, 'reviewer_id');
    }

    public function reviewedDuplicateCandidates(): HasMany
    {
        return $this->hasMany(
            DocumentDuplicateCandidate::class,
            'reviewed_by'
        );
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }
}
