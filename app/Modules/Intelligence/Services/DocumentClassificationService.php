<?php

namespace App\Modules\Intelligence\Services;

use App\Models\AiPromptVersion;
use App\Models\Document;
use App\Models\DocumentProcessingAttempt;
use App\Models\DocumentProcessingLog;
use App\Models\DocumentType;
use App\Models\ProcessingAttemptPrompt;
use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\Documents\DTOs\PdfTextExtractionResult;
use App\Modules\Intelligence\DTOs\DocumentClassificationResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class DocumentClassificationService
{
  private const PROMPT_KEY = 'document_classification';

  private const PROMPT_STAGE = 'classification';

  private const SUPPORTED_CODES = [
    'COMMERCIAL_INVOICE',
    'PURCHASE_ORDER',
  ];

  public function __construct(
    private readonly AIProviderInterface $aiProvider
  ) {}

  public function classify(
    DocumentProcessingAttempt $attempt,
    PdfTextExtractionResult $pdfResult
  ): DocumentClassificationResult {
    $attempt->loadMissing([
      'document.documentType',
    ]);

    if (! $attempt->document) {
      throw new \RuntimeException(
        'The processing attempt is not associated with a document.'
      );
    }

    if (! $pdfResult->hasExtractableText) {
      return $this->storeResult(
        $attempt,
        new DocumentClassificationResult(
          status: 'requires_visual_processing',
          documentTypeId: null,
          documentTypeCode: null,
          confidence: null,
          evidence: [],
          reason: 'The PDF does not contain extractable text.',
          provider: (string) config('ai.default', 'mock'),
          model: null,
          promptVersion: null,
          requiresVisualProcessing: true,
        ),
        [
          'page_count' => $pdfResult->pageCount,
          'character_count' => $pdfResult->characterCount,
        ]
      );
    }

    $promptVersion = $this->getLatestPromptVersion();

    $documentTypes = DocumentType::query()
      ->where('is_active', true)
      ->whereIn('code', self::SUPPORTED_CODES)
      ->orderBy('code')
      ->get(['id', 'code', 'name', 'description']);

    $allowedTypes = $documentTypes->map(
      fn(DocumentType $type) => [
        'code' => $type->code,
        'name' => $type->name,
        'description' => $type->description,
      ]
    )->values()->all();

    $selectedType = $attempt->document->documentType;

    $userPrompt = str_replace(
      [
        '{{allowed_document_types}}',
        '{{selected_document_type}}',
        '{{document_text}}',
      ],
      [
        json_encode(
          $allowedTypes,
          JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        ),
        $selectedType
          ? $selectedType->code . ' - ' . $selectedType->name
          : 'Not specified',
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
        documentTypes: $documentTypes,
        provider: (string) ($response['provider'] ?? 'unknown'),
        model: isset($response['model'])
          ? (string) $response['model']
          : null,
        promptVersion: $promptVersion->version,
      );

      return $this->storeResult(
        attempt: $attempt,
        result: $result,
        metadata: [
          'page_count' => $pdfResult->pageCount,
          'character_count' => $pdfResult->characterCount,
          'duration_ms' => $this->durationInMilliseconds($startedAt),
          'finish_reason' => $response['finish_reason'] ?? null,
          'prompt_key' => self::PROMPT_KEY,
          'prompt_version' => $promptVersion->version,
        ]
      );
    } catch (Throwable $exception) {
      $this->writeLog(
        attempt: $attempt,
        status: 'failed',
        message: 'Document classification failed.',
        metadata: [
          'error_class' => $exception::class,
          'error_message' => mb_substr(
            $exception->getMessage(),
            0,
            500
          ),
          'duration_ms' => $this->durationInMilliseconds($startedAt),
        ]
      );

      Log::warning('Document classification failed.', [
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
        'Document classification prompt has not been seeded.'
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
        'AI classification response is not valid JSON.',
        previous: $exception
      );
    }

    if (! is_array($decoded)) {
      throw new \UnexpectedValueException(
        'AI classification response must be a JSON object.'
      );
    }

    return $decoded;
  }

  private function buildResult(
    array $parsed,
    $documentTypes,
    string $provider,
    ?string $model,
    int $promptVersion
  ): DocumentClassificationResult {
    $code = strtoupper(trim(
      (string) ($parsed['document_type_code'] ?? '')
    ));

    $rawConfidence = $parsed['confidence'] ?? null;

    $confidence = is_numeric($rawConfidence)
      ? (float) $rawConfidence
      : null;

    if (
      $confidence === null
      || ! is_finite($confidence)
      || $confidence < 0
      || $confidence > 1
    ) {
      throw new \UnexpectedValueException(
        'AI classification confidence must be a number between 0 and 1.'
      );
    }

    $evidence = $parsed['evidence'] ?? [];

    if (! is_array($evidence)) {
      throw new \UnexpectedValueException(
        'AI classification evidence must be an array.'
      );
    }

    $evidence = collect($evidence)
      ->filter(fn($item) => is_string($item))
      ->map(fn(string $item) => mb_substr(trim($item), 0, 300))
      ->filter()
      ->take(10)
      ->values()
      ->all();

    $reason = isset($parsed['reason']) && is_string($parsed['reason'])
      ? mb_substr(trim($parsed['reason']), 0, 1000)
      : null;

    if ($code === 'UNKNOWN') {
      return new DocumentClassificationResult(
        status: 'unknown',
        documentTypeId: null,
        documentTypeCode: null,
        confidence: $confidence,
        evidence: $evidence,
        reason: $reason,
        provider: $provider,
        model: $model,
        promptVersion: $promptVersion,
      );
    }

    if (
      $code === 'UNSUPPORTED'
      || ! in_array($code, self::SUPPORTED_CODES, true)
    ) {
      return new DocumentClassificationResult(
        status: 'unsupported',
        documentTypeId: null,
        documentTypeCode: null,
        confidence: $confidence,
        evidence: $evidence,
        reason: $reason,
        provider: $provider,
        model: $model,
        promptVersion: $promptVersion,
      );
    }

    $documentType = $documentTypes->firstWhere('code', $code);

    if (! $documentType) {
      return new DocumentClassificationResult(
        status: 'unsupported',
        documentTypeId: null,
        documentTypeCode: $code,
        confidence: $confidence,
        evidence: $evidence,
        reason: 'The predicted document type is not currently active or configured.',
        provider: $provider,
        model: $model,
        promptVersion: $promptVersion,
      );
    }

    $minimumConfidence = (float) config(
      'ai.classification.min_confidence',
      0.65
    );

    if ($confidence < $minimumConfidence) {
      return new DocumentClassificationResult(
        status: 'low_confidence',
        documentTypeId: null,
        documentTypeCode: $code,
        confidence: $confidence,
        evidence: $evidence,
        reason: $reason,
        provider: $provider,
        model: $model,
        promptVersion: $promptVersion,
      );
    }

    return new DocumentClassificationResult(
      status: 'classified',
      documentTypeId: $documentType->id,
      documentTypeCode: $documentType->code,
      confidence: $confidence,
      evidence: $evidence,
      reason: $reason,
      provider: $provider,
      model: $model,
      promptVersion: $promptVersion,
    );
  }

  private function storeResult(
    DocumentProcessingAttempt $attempt,
    DocumentClassificationResult $result,
    array $metadata = []
  ): DocumentClassificationResult {
    DB::transaction(function () use ($attempt, $result, $metadata) {
      $lockedAttempt = DocumentProcessingAttempt::query()
        ->lockForUpdate()
        ->findOrFail($attempt->id);

      $lockedAttempt->update([
        'classified_document_type_id' => $result->documentTypeId,
        'classification_confidence' => $result->confidence,
        'classification_result' => $result->toArray(),
      ]);

      $this->writeLog(
        attempt: $lockedAttempt,
        status: 'succeeded',
        message: 'Document classification completed.',
        metadata: array_merge(
          $metadata,
          [
            'classification_status' => $result->status,
            'document_type_code' => $result->documentTypeCode,
            'confidence' => $result->confidence,
          ]
        )
      );
    });

    return $result;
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
