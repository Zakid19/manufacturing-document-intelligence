<?php

namespace App\Modules\Intelligence\Services;

use App\Models\AiPromptVersion;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentProcessingLog;
use App\Models\ProcessingAttemptPrompt;
use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\Documents\DTOs\PdfTextExtractionResult;
use App\Modules\Intelligence\DTOs\DocumentInformationExtractionResult;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class DocumentInformationExtractionService
{
  private const PROMPT_KEY = 'document_information_extraction';

  private const PROMPT_STAGE = 'information_extraction';

  private const ALLOWED_DOCUMENT_TYPES = [
    'COMMERCIAL_INVOICE',
    'PURCHASE_ORDER',
  ];

  private const HEADER_FIELDS = [
    'document_number',
    'document_date',
    'supplier_name',
    'supplier_address',
    'buyer_name',
    'buyer_address',
    'currency_code',
    'subtotal',
    'tax_amount',
    'total_amount',
    'due_date',
    'expected_delivery_date',
    'payment_terms',
  ];

  public function __construct(
    private readonly AIProviderInterface $aiProvider
  ) {}

  public function extract(
    DocumentProcessingAttempt $attempt,
    PdfTextExtractionResult $pdfResult
  ): DocumentInformationExtractionResult {
    $attempt->loadMissing('classifiedDocumentType');

    if (! $attempt->classifiedDocumentType) {
      throw new \RuntimeException(
        'Document classification must succeed before information extraction.'
      );
    }

    $documentTypeCode = $attempt->classifiedDocumentType->code;

    if (! in_array(
      $documentTypeCode,
      self::ALLOWED_DOCUMENT_TYPES,
      true
    )) {
      throw new \RuntimeException(
        'The classified document type is not supported for extraction.'
      );
    }

    $classificationResult = $attempt->classification_result ?? [];

    if (($classificationResult['status'] ?? null) !== 'classified') {
      throw new \RuntimeException(
        'Document classification status is not classified.'
      );
    }

    if (! $pdfResult->hasExtractableText) {
      throw new \RuntimeException(
        'PDF has no extractable text. Visual processing is required.'
      );
    }

    $promptVersion = $this->getLatestPromptVersion();

    $userPrompt = str_replace(
      [
        '{{document_type_code}}',
        '{{document_text}}',
      ],
      [
        $documentTypeCode,
        $pdfResult->text,
      ],
      $promptVersion->user_prompt_template
    );

    ProcessingAttemptPrompt::firstOrCreate(
      [
        'processing_attempt_id' => $attempt->id,
        'stage' => self::PROMPT_STAGE,
      ],
      [
        'ai_prompt_version_id' => $promptVersion->id,
        'created_at' => now(),
      ]
    );

    $startedAt = hrtime(true);

    try {
      $response = $this->aiProvider->generate(
        systemPrompt: $promptVersion->system_prompt,
        userPrompt: $userPrompt,
        attachments: [],
        options: [
          'stage' => self::PROMPT_STAGE,
        ]
      );

      $parsed = $this->parseResponse(
        (string) ($response['text'] ?? '')
      );

      $result = $this->buildResult(
        parsed: $parsed,
        expectedDocumentType: $documentTypeCode,
        provider: (string) ($response['provider'] ?? 'unknown'),
        model: isset($response['model'])
          ? (string) $response['model']
          : null,
        promptVersion: $promptVersion->version,
      );

      $this->writeLog(
        attempt: $attempt,
        status: 'succeeded',
        message: 'Document information extraction completed.',
        metadata: [
          'document_type_code' => $documentTypeCode,
          'item_count' => count($result->items),
          'evidence_count' => count($result->evidence),
          'provider' => $result->provider,
          'model' => $result->model,
          'prompt_version' => $result->promptVersion,
          'duration_ms' => $this->durationInMilliseconds($startedAt),
          'page_count' => $pdfResult->pageCount,
          'character_count' => $pdfResult->characterCount,
        ]
      );

      return $result;
    } catch (Throwable $exception) {
      $this->writeLog(
        attempt: $attempt,
        status: 'failed',
        message: 'Document information extraction failed.',
        metadata: [
          'error_class' => $exception::class,
          'duration_ms' => $this->durationInMilliseconds($startedAt),
        ]
      );

      Log::warning('Document information extraction failed.', [
        'processing_attempt_id' => $attempt->id,
        'exception' => $exception::class,
      ]);

      throw $exception;
    }
  }

  private function getLatestPromptVersion(): AiPromptVersion
  {
    $prompt = AiPromptVersion::query()
      ->where('prompt_key', self::PROMPT_KEY)
      ->orderByDesc('version')
      ->first();

    if (! $prompt) {
      throw new \RuntimeException(
        'Document information extraction prompt has not been seeded.'
      );
    }

    return $prompt;
  }

  private function parseResponse(string $text): array
  {
    $text = trim($text);

    $text = preg_replace(
      '/^```(?:json)?\s*|\s*```$/i',
      '',
      $text
    );

    try {
      $decoded = json_decode(
        $text,
        true,
        512,
        JSON_THROW_ON_ERROR
      );
    } catch (JsonException $exception) {
      throw new \UnexpectedValueException(
        'AI extraction response is not valid JSON.',
        previous: $exception
      );
    }

    if (! is_array($decoded)) {
      throw new \UnexpectedValueException(
        'AI extraction response must be a JSON object.'
      );
    }

    return $decoded;
  }

  private function buildResult(
    array $parsed,
    string $expectedDocumentType,
    string $provider,
    ?string $model,
    int $promptVersion
  ): DocumentInformationExtractionResult {
    $returnedType = strtoupper(trim(
      (string) ($parsed['document_type_code'] ?? '')
    ));

    if ($returnedType !== $expectedDocumentType) {
      throw new \UnexpectedValueException(
        'AI extraction document type does not match the classification result.'
      );
    }

    $rawFields = $parsed['fields'] ?? null;

    if (! is_array($rawFields)) {
      throw new \UnexpectedValueException(
        'AI extraction fields must be an object.'
      );
    }

    $fields = [];

    foreach (self::HEADER_FIELDS as $field) {
      $value = $rawFields[$field] ?? null;

      if ($value !== null && ! is_scalar($value)) {
        throw new \UnexpectedValueException(
          "Invalid value for extraction field: {$field}."
        );
      }

      $fields[$field] = $value === null
        ? null
        : trim((string) $value);
    }

    foreach (
      [
        'subtotal',
        'tax_amount',
        'total_amount',
      ] as $numericField
    ) {
      $value = $rawFields[$numericField];

      if ($value === null) {
        continue;
      }

      if (
        ! is_numeric($value)
        || ! is_finite((float) $value)
      ) {
        throw new \UnexpectedValueException(
          "Extraction field {$numericField} must be numeric or null."
        );
      }

      $fields[$numericField] = (float) $value;
    }

    foreach (
      [
        'document_date',
        'due_date',
        'expected_delivery_date',
      ] as $dateField
    ) {
      $fields[$dateField] = $this->normalizeDate(
        $fields[$dateField],
        $dateField
      );
    }

    $currency = $fields['currency_code'];

    if (
      $currency !== null
      && ! preg_match('/^[A-Za-z]{3}$/', $currency)
    ) {
      throw new \UnexpectedValueException(
        'Currency code must contain exactly three letters.'
      );
    }

    $fields['currency_code'] = $currency === null
      ? null
      : strtoupper($currency);

    $additionalFields = $rawFields['additional_fields'] ?? [];

    if (! is_array($additionalFields)) {
      throw new \UnexpectedValueException(
        'Additional extraction fields must be an object.'
      );
    }

    $fields['additional_fields'] = $additionalFields;

    $items = $this->normalizeItems(
      $parsed['items'] ?? null
    );

    $evidence = $this->normalizeEvidence(
      $parsed['evidence'] ?? null
    );

    return new DocumentInformationExtractionResult(
      documentTypeCode: $expectedDocumentType,
      fields: $fields,
      items: $items,
      evidence: $evidence,
      provider: $provider,
      model: $model,
      promptVersion: $promptVersion,
    );
  }

  private function normalizeDate(
    ?string $value,
    string $field
  ): ?string {
    if ($value === null || $value === '') {
      return null;
    }

    $date = \DateTimeImmutable::createFromFormat(
      '!Y-m-d',
      $value
    );

    if (
      ! $date
      || $date->format('Y-m-d') !== $value
    ) {
      throw new \UnexpectedValueException(
        "Extraction field {$field} must use YYYY-MM-DD format."
      );
    }

    return $value;
  }

  private function normalizeItems(mixed $items): array
  {
    if (! is_array($items)) {
      throw new \UnexpectedValueException(
        'Extraction items must be an array.'
      );
    }

    $normalized = [];

    foreach ($items as $index => $item) {
      if (! is_array($item)) {
        throw new \UnexpectedValueException(
          'Each extraction item must be an object.'
        );
      }

      $lineNumber = $item['line_number'] ?? ($index + 1);

      if (
        filter_var($lineNumber, FILTER_VALIDATE_INT) === false
        || (int) $lineNumber < 1
      ) {
        throw new \UnexpectedValueException(
          'Extraction item line number must be a positive integer.'
        );
      }

      $normalizedItem = [
        'line_number' => (int) $lineNumber,
        'description' => $this->nullableString(
          $item['description'] ?? null,
          'item description'
        ),
        'quantity' => $this->nullableNumber(
          $item['quantity'] ?? null,
          'item quantity'
        ),
        'unit' => $this->nullableString(
          $item['unit'] ?? null,
          'item unit'
        ),
        'unit_price' => $this->nullableNumber(
          $item['unit_price'] ?? null,
          'item unit price'
        ),
        'line_total' => $this->nullableNumber(
          $item['line_total'] ?? null,
          'item line total'
        ),
      ];

      $normalized[] = $normalizedItem;
    }

    return $normalized;
  }

  private function normalizeEvidence(mixed $evidence): array
  {
    if (! is_array($evidence)) {
      throw new \UnexpectedValueException(
        'Extraction evidence must be an array.'
      );
    }

    $normalized = [];

    foreach ($evidence as $item) {
      if (! is_array($item)) {
        throw new \UnexpectedValueException(
          'Each evidence entry must be an object.'
        );
      }

      $fieldPath = $item['field_path'] ?? null;

      if (
        ! is_string($fieldPath)
        || trim($fieldPath) === ''
      ) {
        throw new \UnexpectedValueException(
          'Evidence field_path is required.'
        );
      }

      $pageNumber = $item['page_number'] ?? null;

      if (
        $pageNumber !== null
        && (
          filter_var($pageNumber, FILTER_VALIDATE_INT) === false
          || (int) $pageNumber < 1
        )
      ) {
        throw new \UnexpectedValueException(
          'Evidence page number must be a positive integer or null.'
        );
      }

      $quotedText = $this->nullableString(
        $item['quoted_text'] ?? null,
        'evidence quoted text'
      );

      $boundingBox = $item['bounding_box'] ?? null;

      if (
        $boundingBox !== null
        && ! is_array($boundingBox)
      ) {
        throw new \UnexpectedValueException(
          'Evidence bounding box must be an object or null.'
        );
      }

      $normalized[] = [
        'field_path' => mb_substr(trim($fieldPath), 0, 255),
        'page_number' => $pageNumber === null
          ? null
          : (int) $pageNumber,
        'quoted_text' => $quotedText,
        'bounding_box' => $boundingBox,
      ];
    }

    return $normalized;
  }

  private function nullableString(
    mixed $value,
    string $field
  ): ?string {
    if ($value === null) {
      return null;
    }

    if (! is_scalar($value)) {
      throw new \UnexpectedValueException(
        "The {$field} must be a string or null."
      );
    }

    $value = trim((string) $value);

    return $value === '' ? null : $value;
  }

  private function nullableNumber(
    mixed $value,
    string $field
  ): ?float {
    if ($value === null || $value === '') {
      return null;
    }

    if (
      ! is_numeric($value)
      || ! is_finite((float) $value)
    ) {
      throw new \UnexpectedValueException(
        "The {$field} must be numeric or null."
      );
    }

    return (float) $value;
  }

  private function writeLog(
    DocumentProcessingAttempt $attempt,
    string $status,
    string $message,
    array $metadata = []
  ): void {
    DocumentProcessingLog::query()->create([
      'processing_attempt_id' => $attempt->id,
      'stage' => self::PROMPT_STAGE,
      'status' => $status,
      'message' => $message,
      'metadata' => $metadata,
      'duration_ms' => $metadata['duration_ms'] ?? null,
      'created_at' => now(),
    ]);
  }

  private function durationInMilliseconds(int $startedAt): int
  {
    return (int) round(
      (hrtime(true) - $startedAt) / 1_000_000
    );
  }
}
