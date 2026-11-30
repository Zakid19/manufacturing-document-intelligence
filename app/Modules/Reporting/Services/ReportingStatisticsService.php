<?php

namespace App\Modules\Reporting\Services;

class ReportingStatisticsService
{
  public function __construct(
    private readonly DocumentStatisticsService $documentStatistics,
    private readonly ClassificationStatisticsService $classificationStatistics,
    private readonly ProcessingStatisticsService $processingStatistics,
  ) {}

  /**
   * Generate all processing and classification report statistics.
   *
   * Document statistics are document-level.
   * Classification statistics use the latest attempt per document.
   * Processing statistics are attempt-level.
   */
  public function generate(array $filters): array
  {
    return [
      'documents' => $this->documentStatistics->generate($filters),

      'classification' => $this->classificationStatistics->generate($filters),

      'processing' => $this->processingStatistics->generate($filters),
    ];
  }
}
