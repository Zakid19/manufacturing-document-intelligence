<?php

namespace App\Modules\AI\Contracts;

interface AIProviderInterface
{
  /**
   * Generate AI content.
   *
   * Attachments must contain:
   * - mime_type: MIME type of the file
   * - data: Base64-encoded file content
   *
   * @return array{
   *     text: string,
   *     provider: string,
   *     model: string,
   *     finish_reason: string|null,
   *     usage: array,
   *     raw: array
   * }
   */
  public function generate(
    string $systemPrompt,
    string $userPrompt,
    array $attachments = [],
    array $options = []
  ): array;
}
