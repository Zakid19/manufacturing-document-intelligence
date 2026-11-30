<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\AI\Exceptions\AIProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

class GroqProvider implements AIProviderInterface
{
  public function generate(
    string $systemPrompt,
    string $userPrompt,
    array $attachments = [],
    array $options = []
  ): array {
    $apiKey = (string) config('ai.providers.groq.api_key', '');
    $baseUrl = (string) config(
      'ai.providers.groq.base_url',
      'https://api.groq.com/openai/v1'
    );
    $model = (string) config('ai.providers.groq.model', '');

    if ($apiKey === '') {
      throw new AIProviderException('Groq API key is not configured.');
    }

    if ($model === '') {
      throw new AIProviderException('Groq model is not configured.');
    }

    if ($baseUrl === '') {
      throw new AIProviderException('Groq base URL is not configured.');
    }

    if ($attachments !== []) {
      throw new InvalidArgumentException(
        'GroqProvider currently supports text-only requests. Attachments are not supported.'
      );
    }

    $messages = [];

    if ($systemPrompt !== '') {
      $messages[] = [
        'role' => 'system',
        'content' => $systemPrompt,
      ];
    }

    $messages[] = [
      'role' => 'user',
      'content' => $userPrompt,
    ];

    $payload = [
      'model' => $model,
      'messages' => $messages,
    ];

    $generationOptions = array_merge(
      (array) config('ai.generation', []),
      (array) config('ai.providers.groq.generation', []),
      (array) ($options['generation_config'] ?? [])
    );

    // Map the existing project's Gemini-style token key to Groq's API key.
    if (
      isset($generationOptions['maxOutputTokens'])
      && ! isset($generationOptions['max_completion_tokens'])
    ) {
      $generationOptions['max_completion_tokens']
        = $generationOptions['maxOutputTokens'];
    }

    unset($generationOptions['maxOutputTokens']);

    // Do not forward internal application options such as "stage".
    $allowedGenerationKeys = [
      'temperature',
      'top_p',
      'max_completion_tokens',
      'stop',
      'presence_penalty',
      'frequency_penalty',
      'seed',
      'reasoning_effort',
      'reasoning_format',
    ];

    foreach ($generationOptions as $key => $value) {
      if (in_array($key, $allowedGenerationKeys, true)) {
        $payload[$key] = $value;
      }
    }

    if (isset($options['response_format']) && is_array($options['response_format'])) {
      $payload['response_format'] = $options['response_format'];
    }

    $timeout = max(1, (int) config('ai.providers.groq.timeout', 90));
    $connectTimeout = max(1, (int) config('ai.providers.groq.connect_timeout', 15));

    try {
      $response = Http::acceptJson()
        ->withToken($apiKey)
        ->connectTimeout($connectTimeout)
        ->timeout($timeout)
        ->post(rtrim($baseUrl, '/') . '/chat/completions', $payload);
    } catch (ConnectionException $exception) {
      throw new AIProviderException(
        'Unable to connect to Groq API.',
        null,
        $exception
      );
    } catch (Throwable $exception) {
      throw new AIProviderException(
        'An unexpected error occurred while communicating with Groq API.',
        null,
        $exception
      );
    }

    if (! $response->successful()) {
      $errorMessage = $response->json('error.message')
        ?? $response->json('message')
        ?? 'Groq API returned an unsuccessful response.';

      throw new AIProviderException(
        'Groq API request failed: ' . (string) $errorMessage,
        $response->status()
      );
    }

    $responseData = $response->json();

    if (! is_array($responseData)) {
      throw new AIProviderException(
        'Groq API returned an invalid JSON response.'
      );
    }

    $choice = $responseData['choices'][0] ?? null;
    $message = is_array($choice) ? ($choice['message'] ?? null) : null;
    $text = is_array($message) ? ($message['content'] ?? null) : null;

    if (! is_string($text)) {
      throw new AIProviderException(
        'Groq API response does not contain valid assistant text.'
      );
    }

    return [
      'text' => $text,
      'provider' => 'groq',
      'model' => (string) ($responseData['model'] ?? $model),
      'finish_reason' => $choice['finish_reason'] ?? null,
      'usage' => is_array($responseData['usage'] ?? null)
        ? $responseData['usage']
        : [],
      'raw' => $responseData,
    ];
  }
}
