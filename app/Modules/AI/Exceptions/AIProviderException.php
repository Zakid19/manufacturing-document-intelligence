<?php

namespace App\Modules\AI\Exceptions;

use RuntimeException;
use Throwable;

class AIProviderException extends RuntimeException
{
  public function __construct(
    string $message,
    public readonly ?int $httpStatus = null,
    ?Throwable $previous = null
  ) {
    parent::__construct(
      $message,
      $httpStatus ?? 0,
      $previous
    );
  }
}
