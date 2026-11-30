<?php

namespace Tests\Unit\AI;

use App\Modules\AI\Exceptions\AIProviderException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AIProviderExceptionTest extends TestCase
{
  public function test_it_stores_http_status_as_exception_code(): void
  {
    $exception = new AIProviderException(
      message: 'Provider rate limit exceeded.',
      httpStatus: 429,
    );

    $this->assertSame('Provider rate limit exceeded.', $exception->getMessage());
    $this->assertSame(429, $exception->httpStatus);
    $this->assertSame(429, $exception->getCode());
    $this->assertNull($exception->getPrevious());
  }

  public function test_it_preserves_previous_exception(): void
  {
    $previous = new RuntimeException('Connection timed out.');

    $exception = new AIProviderException(
      message: 'AI provider request failed.',
      httpStatus: 504,
      previous: $previous,
    );

    $this->assertSame(504, $exception->httpStatus);
    $this->assertSame($previous, $exception->getPrevious());
  }

  public function test_it_supports_exception_without_http_status(): void
  {
    $exception = new AIProviderException('Provider configuration is invalid.');

    $this->assertNull($exception->httpStatus);
    $this->assertSame(0, $exception->getCode());
  }
}
