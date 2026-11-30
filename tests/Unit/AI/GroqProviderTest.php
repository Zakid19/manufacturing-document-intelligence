<?php

namespace Tests\Unit\AI;

use App\Modules\AI\Exceptions\AIProviderException;
use App\Modules\AI\Providers\GroqProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroqProviderTest extends TestCase
{
  protected function setUp(): void
  {
    parent::setUp();

    config([
      'ai.providers.groq.api_key' => 'test-groq-key',
      'ai.providers.groq.base_url' => 'https://api.groq.test/openai/v1',
      'ai.providers.groq.model' => 'qwen/qwen3.8-27b',
      'ai.providers.groq.timeout' => 30,
      'ai.providers.groq.connect_timeout' => 5,
      'ai.providers.groq.generation' => [
        'temperature' => 0.1,
        'max_completion_tokens' => 2048,
      ],
      'ai.generation' => [
        'temperature' => 0.1,
        'maxOutputTokens' => 8192,
      ],
    ]);
  }

  public function test_it_sends_chat_completion_and_normalizes_response(): void
  {
    Http::fake([
      'api.groq.test/*' => Http::response([
        'model' => 'qwen/qwen3.8-27b',
        'choices' => [
          [
            'message' => [
              'role' => 'assistant',
              'content' => '{"ok":true}',
            ],
            'finish_reason' => 'stop',
          ],
        ],
        'usage' => [
          'prompt_tokens' => 100,
          'completion_tokens' => 20,
          'total_tokens' => 120,
        ],
      ], 200),
    ]);

    $result = app(GroqProvider::class)->generate(
      'You are a JSON assistant.',
      'Return JSON.',
      [],
      ['stage' => 'classification']
    );

    $this->assertSame('{"ok":true}', $result['text']);
    $this->assertSame('groq', $result['provider']);
    $this->assertSame('qwen/qwen3.8-27b', $result['model']);
    $this->assertSame('stop', $result['finish_reason']);
    $this->assertSame(120, $result['usage']['total_tokens']);

    Http::assertSent(function ($request): bool {
      return $request->url() === 'https://api.groq.test/openai/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer test-groq-key')
        && $request['model'] === 'qwen/qwen3.8-27b'
        && $request['messages'][0]['role'] === 'system'
        && $request['messages'][1]['role'] === 'user'
        && $request['max_completion_tokens'] === 2048
        && ! array_key_exists('stage', $request->data());
    });
  }

  public function test_it_omits_system_message_when_system_prompt_is_empty(): void
  {
    Http::fake([
      '*' => Http::response([
        'model' => 'qwen/qwen3.8-27b',
        'choices' => [
          [
            'message' => ['content' => 'hello'],
            'finish_reason' => 'stop',
          ],
        ],
      ], 200),
    ]);

    app(GroqProvider::class)->generate('', 'Say hello.');

    Http::assertSent(function ($request): bool {
      return count($request['messages']) === 1
        && $request['messages'][0]['role'] === 'user';
    });
  }

  public function test_it_throws_exception_when_api_key_is_missing(): void
  {
    config(['ai.providers.groq.api_key' => null]);

    $this->expectException(AIProviderException::class);
    $this->expectExceptionMessage('Groq API key is not configured.');

    app(GroqProvider::class)->generate('', 'Hello');
  }

  public function test_it_throws_exception_for_unsuccessful_http_response(): void
  {
    Http::fake([
      '*' => Http::response([
        'error' => ['message' => 'Rate limit reached'],
      ], 429),
    ]);

    try {
      app(GroqProvider::class)->generate('', 'Hello');
      $this->fail('Expected GroqProvider to throw AIProviderException.');
    } catch (AIProviderException $exception) {
      $this->assertSame(429, $exception->httpStatus);
      $this->assertStringContainsString(
        'Rate limit reached',
        $exception->getMessage()
      );
    }
  }

  public function test_it_wraps_connection_errors(): void
  {
    Http::fake(function () {
      throw new ConnectionException('Connection timed out.');
    });

    try {
      app(GroqProvider::class)->generate('', 'Hello');
      $this->fail('Expected GroqProvider to throw AIProviderException.');
    } catch (AIProviderException $exception) {
      $this->assertStringContainsString(
        'Unable to connect to Groq API.',
        $exception->getMessage()
      );
      $this->assertInstanceOf(
        ConnectionException::class,
        $exception->getPrevious()
      );
    }
  }

  public function test_it_rejects_malformed_success_response(): void
  {
    Http::fake([
      '*' => Http::response([
        'model' => 'qwen/qwen3.8-27b',
        'choices' => [],
      ], 200),
    ]);

    $this->expectException(AIProviderException::class);
    $this->expectExceptionMessage(
      'Groq API response does not contain valid assistant text.'
    );

    app(GroqProvider::class)->generate('', 'Hello');
  }

  public function test_it_rejects_attachments_until_multimodal_support_is_implemented(): void
  {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage(
      'GroqProvider currently supports text-only requests.'
    );

    app(GroqProvider::class)->generate(
      '',
      'Describe this file.',
      [['mime_type' => 'application/pdf', 'data' => 'ZmFrZQ==']]
    );
  }

  public function test_it_passes_json_response_format_when_requested(): void
  {
    Http::fake([
      '*' => Http::response([
        'model' => 'qwen/qwen3.8-27b',
        'choices' => [
          [
            'message' => ['content' => '{"valid":true}'],
            'finish_reason' => 'stop',
          ],
        ],
      ], 200),
    ]);

    app(GroqProvider::class)->generate(
      '',
      'Return JSON.',
      [],
      ['response_format' => ['type' => 'json_object']]
    );

    Http::assertSent(
      fn($request): bool =>
      $request['response_format']['type'] === 'json_object'
    );
  }
}
