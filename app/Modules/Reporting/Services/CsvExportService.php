<?php

namespace App\Modules\Reporting\Services;

use DateTimeInterface;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportService
{
  /**
   * Stream CSV data as a downloadable response.
   *
   * @param string $filename
   * @param array<int, string> $headers
   * @param iterable<array<int, mixed>> $rows
   */
  public function stream(
    string $filename,
    array $headers,
    iterable $rows
  ): StreamedResponse {
    $filename = $this->sanitizeFilename($filename);

    return response()->streamDownload(
      function () use ($headers, $rows): void {
        $output = fopen('php://output', 'w');

        if ($output === false) {
          return;
        }

        try {
          // Write CSV column headers.
          fputcsv(
            $output,
            array_map(
              fn($value) => $this->sanitizeCell($value),
              $headers
            ),
            ',',
            '"',
            ''
          );

          // Stream each data row.
          foreach ($rows as $row) {
            fputcsv(
              $output,
              array_map(
                fn($value) => $this->sanitizeCell($value),
                $row
              ),
              ',',
              '"',
              ''
            );
          }
        } finally {
          fclose($output);
        }
      },
      $filename,
      [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'X-Content-Type-Options' => 'nosniff',
      ]
    );
  }

  /**
   * Convert values into safe CSV cell values.
   */
  private function sanitizeCell(mixed $value): string|int|float
  {
    if ($value === null) {
      return '';
    }

    if (is_bool($value)) {
      return $value ? 'Yes' : 'No';
    }

    if ($value instanceof DateTimeInterface) {
      return $value->format('Y-m-d H:i:s');
    }

    if (is_int($value) || is_float($value)) {
      return $value;
    }

    if (! is_string($value)) {
      $value = (string) $value;
    }

    // Prevent spreadsheet formula injection.
    if (preg_match('/^[\t\r ]*[=+\-@]/', $value) === 1) {
      return "'" . $value;
    }

    return $value;
  }

  /**
   * Keep the download filename safe and predictable.
   */
  private function sanitizeFilename(string $filename): string
  {
    $filename = basename($filename);

    $filename = Str::of($filename)
      ->replaceMatches('/[^A-Za-z0-9._-]/', '_')
      ->trim('_')
      ->toString();

    if ($filename === '' || $filename === '.' || $filename === '..') {
      return 'report.csv';
    }

    if (! str_ends_with(strtolower($filename), '.csv')) {
      $filename .= '.csv';
    }

    return $filename;
  }
}
