<?php

namespace App\Modules\Processing\Contracts;

use App\Models\DocumentProcessingAttempt;

interface DocumentProcessingExecutor
{
  /**
   * Execute the document processing pipeline for an attempt.
   *
   * The implementation will be connected to PDF extraction,
   * AI classification, and information extraction stages.
   */
  public function execute(
    DocumentProcessingAttempt $attempt
  ): void;
}
