<?php

namespace App\Modules\Documents\Services;

use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class DocumentAccessService
{
  /**
   * Get documents visible to the authenticated user.
   *
   * Users with documents.view_all can access all documents.
   * Users with documents.view_own can only access their own documents.
   */
  public function queryVisibleTo(User $user): Builder
  {
    $query = Document::query();

    if ($user->can('documents.view_all')) {
      return $query;
    }

    if ($user->can('documents.view_own')) {
      return $query->where('uploaded_by', $user->getKey());
    }

    throw new AuthorizationException(
      'You are not authorized to view documents.'
    );
  }
}
