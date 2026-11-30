<?php

namespace App\Modules\Audit\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
  /**
   * Record an audit event for a model subject.
   *
   * This method participates in an existing database
   * transaction when called inside DB::transaction().
   */
  public function record(
    ?User $actor,
    Model $subject,
    string $event,
    ?string $description = null,
    array $properties = []
  ): AuditLog {
    $request = app()->runningInConsole()
      ? null
      : request();

    return AuditLog::query()->create([
      'actor_id' => $actor?->id,
      'event' => $event,
      'subject_type' => $subject->getMorphClass(),
      'subject_id' => $subject->getKey(),
      'description' => $description,
      'properties' => $properties ?: null,
      'ip_address' => $request?->ip(),
      'user_agent' => $request
        ? $request->userAgent()
        : null,
    ]);
  }
}
