<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Modules\Documents\Services\DocumentFileIntegrityService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Throwable;

class DocumentPreviewController extends Controller
{
    public function __construct(
        private readonly DocumentFileIntegrityService $integrityService
    ) {}

    public function __invoke(Document $document)
    {
        $documentFile = $document->file;

        if (! $documentFile) {
            abort(404, 'Document file not found.');
        }

        if (
            strtolower((string) $documentFile->mime_type) !== 'application/pdf' ||
            strtolower((string) $documentFile->extension) !== 'pdf'
        ) {
            abort(404, 'The requested file is not a PDF document.');
        }

        try {
            $isValid = $this->integrityService->verify($documentFile);
        } catch (Throwable $exception) {
            report($exception);

            abort(404, 'PDF preview is unavailable.');
        }

        if (! $isValid) {
            abort(404, 'PDF file is missing or failed integrity verification.');
        }

        $configuredDisk = (string) config(
            'document-storage.disk',
            'private_documents'
        );

        $disk = Storage::disk($configuredDisk);

        if (! method_exists($disk, 'path')) {
            abort(500, 'The configured document storage does not support local preview.');
        }

        $absolutePath = $disk->path($documentFile->storage_path);

        $realFilePath = realpath($absolutePath);
        $realRootPath = realpath($disk->path(''));

        if (
            $realFilePath === false ||
            $realRootPath === false ||
            ! is_file($realFilePath) ||
            ! is_readable($realFilePath)
        ) {
            abort(404, 'PDF preview is unavailable.');
        }

        $rootPrefix = rtrim(
            $realRootPath,
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR;

        if (! str_starts_with($realFilePath, $rootPrefix)) {
            abort(404, 'PDF preview is unavailable.');
        }

        $filename = basename(
            str_replace(
                '\\',
                '/',
                (string) $documentFile->original_filename
            )
        );

        $filename = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '_',
            $filename
        );

        if ($filename === '' || $filename === '.' || $filename === '..') {
            $filename = 'document.pdf';
        }

        $disposition = HeaderUtils::makeDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            $filename,
            'document.pdf'
        );

        return response()->file($realFilePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ]);
    }
}
