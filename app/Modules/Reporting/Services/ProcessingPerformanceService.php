<?php

namespace App\Modules\Reporting\Services;

class ProcessingPerformanceService
{
  public function __construct(
    private readonly ProcessingDurationAnalysisService $durationAnalysis,
    private readonly ProcessingPerformanceByTypeService $performanceByType,
    private readonly ProcessingPerformanceTrendService $performanceTrend,
    private readonly SlowProcessingIdentificationService $slowProcessing,
  ) {}

  /**
   * Generate the complete processing performance report.
   */
  public function generate(array $filters): array
  {
    return [
      'duration' => $this->durationAnalysis->generate($filters),

      'by_document_type' => $this->performanceByType->generate($filters),

      'trends' => $this->performanceTrend->generate($filters),

      'slow_processing' => $this->slowProcessing->generate($filters),
    ];
  }
}
