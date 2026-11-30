<?php

namespace App\Modules\AI\Providers;

use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\AI\Exceptions\AIProviderException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class GeminiProvider implements AIProviderInterface
{
  public function generate(
    string $systemPrompt,
    string $userPrompt,
    array $attachments = [],
    array $options = []
  ): array {
    $apiKey = config('ai.providers.gemini.api_key');
    $baseUrl = config('ai.providers.gemini.base_url');
    $model = config('ai.providers.gemini.model');

    if (empty($apiKey)) {
      throw new AIProviderException(
        'Gemini API key is not configured.'
      );
    }

    if (empty($model)) {
      throw new AIProviderException(
        'Gemini model is not configured.'
      );
    }

    if (empty($baseUrl)) {
      throw new AIProviderException(
        'Gemini base URL is not configured.'
      );
    }

    $parts = [
      ['text' => $userPrompt],
    ];

    foreach ($attachments as $attachment) {
      if (
        empty($attachment['mime_type']) ||
        empty($attachment['data'])
      ) {
        throw new InvalidArgumentException(
          'Each attachment must contain mime_type and data.'
        );
      }

      $parts[] = [
        'inline_data' => [
          'mime_type' => $attachment['mime_type'],
          'data' => $attachment['data'],
        ],
      ];
    }

    $payload = [
      'contents' => [
        [
          'role' => 'user',
          'parts' => $parts,
        ],
      ],
    ];

    if ($systemPrompt !== '') {
      $payload['systemInstruction'] = [
        'parts' => [
          ['text' => $systemPrompt],
        ],
      ];
    }

    $generationConfig = array_merge(
      config('ai.generation', []),
      $options['generation_config'] ?? []
    );

    if (!empty($generationConfig)) {
      $payload['generationConfig'] = $generationConfig;
    }

    $timeout = (int) config(
      'ai.providers.gemini.timeout',
      90
    );

    $connectTimeout = (int) config(
      'ai.providers.gemini.connect_timeout',
      15
    );

    try {
      $response = Http::baseUrl(rtrim($baseUrl, '/'))
        ->withHeaders([
          'x-goog-api-key' => $apiKey,
          'Accept' => 'application/json',
        ])
        ->connectTimeout($connectTimeout)
        ->timeout($timeout)
        ->post(
          "/v1beta/models/{$model}:generateContent",
          $payload
        );
    } catch (\Throwable $exception) {
      throw new AIProviderException(
        'Unable to communicate with Gemini API.',
        null,
        $exception
      );
    }

    if (!$response->successful()) {
      $errorMessage = $response->json('error.message')
        ?? 'Gemini API returned an unsuccessful response.';

      throw new AIProviderException(
        "Gemini API request failed: {$errorMessage}",
        $response->status()
      );
    }

    $responseData = $response->json();

    if (!is_array($responseData)) {
      throw new AIProviderException(
        'Gemini API returned an invalid response.'
      );
    }

    $candidate = $responseData['candidates'][0] ?? [];

    $responseParts = $candidate['content']['parts'] ?? [];

    $text = implode(
      "\n",
      array_filter(
        array_map(
          fn(array $part) => $part['text'] ?? '',
          $responseParts
        ),
        fn(string $value) => $value !== ''
      )
    );

    return [
      'text' => $text,
      'provider' => 'gemini',
      'model' => $model,
      'finish_reason' => $candidate['finishReason'] ?? null,
      'usage' => $responseData['usageMetadata'] ?? [],
      'raw' => $responseData,
    ];
  }
}
