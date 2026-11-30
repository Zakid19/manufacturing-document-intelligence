<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('documents.view_own')
            || $user->can('documents.view_all');
    }

    public function view(User $user, Document $document): bool
    {
        if ($user->can('documents.view_all')) {
            return true;
        }

        return $user->can('documents.view_own')
            && $document->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->can('documents.upload');
    }

    public function update(User $user, Document $document): bool
    {
        if ($user->can('documents.update_all')) {
            return true;
        }

        return $user->can('documents.update_own')
            && $document->isOwnedBy($user);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can('documents.delete');
    }

    public function process(User $user, Document $document): bool
    {
        if ($user->can('documents.process_all')) {
            return true;
        }

        return $user->can('documents.process_own')
            && $document->isOwnedBy($user);
    }

    public function viewExtraction(
        User $user,
        Document $document
    ): bool {
        if ($user->can('extraction.view_all')) {
            return true;
        }

        return $user->can('extraction.view_own')
            && $document->isOwnedBy($user);
    }

    public function correctExtraction(
        User $user,
        Document $document
    ): bool {
        if ($user->can('extraction.correct_all')) {
            return true;
        }

        return $user->can('extraction.correct_own')
            && $document->isOwnedBy($user);
    }

    public function submitForReview(
        User $user,
        Document $document
    ): bool {
        return $user->can('reviews.submit')
            && $document->isOwnedBy($user);
    }
}
