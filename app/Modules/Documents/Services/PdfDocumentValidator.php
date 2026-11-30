<?php

namespace App\Modules\Documents\Services;

use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfDocumentValidator
{
  /**
   * Check whether an uploaded file is a readable PDF
   * containing at least one page.
   */
  public function isReadable(UploadedFile $file): bool
  {
    try {
      $parser = new Parser();

      $pdf = $parser->parseFile(
        $file->getRealPath()
      );

      return count($pdf->getPages()) > 0;
    } catch (Throwable) {
      return false;
    }
  }
}
