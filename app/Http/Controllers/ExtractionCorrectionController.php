<?php

namespace App\Http\Controllers;

use App\Http\Requests\Documents\StoreExtractionCorrectionRequest;
use App\Models\Document;
use App\Models\ExtractedDocumentData;
use App\Modules\Workflow\Actions\SaveExtractionCorrectionAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExtractionCorrectionController extends Controller
{
    public function __construct(
        private readonly SaveExtractionCorrectionAction $saveCorrectionAction
    ) {}

    public function edit(
        Document $document,
        ExtractedDocumentData $extraction
    ): View {
        $this->authorize('correctExtraction', $document);

        $this->ensureEditableExtraction($document, $extraction);

        $extraction->load([
            'items' => fn($query) => $query->orderBy('line_number'),
        ]);

        return view('documents.extractions.edit', compact(
            'document',
            'extraction'
        ));
    }

    public function update(
        StoreExtractionCorrectionRequest $request,
        Document $document,
        ExtractedDocumentData $extraction
    ): RedirectResponse {
        $this->authorize('correctExtraction', $document);

        $this->ensureEditableExtraction($document, $extraction);

        $data = $request->validated();

        if ((int) $data['extraction_id'] !== (int) $extraction->id) {
            abort(422, 'Extraction reference does not match the requested resource.');
        }

        $newExtraction = $this->saveCorrectionAction->execute(
            $document,
            $extraction,
            $request->user(),
            $data
        );

        return redirect()
            ->route('documents.show', $document)
            ->with(
                'success',
                "Koreksi berhasil disimpan sebagai extraction version {$newExtraction->extraction_version}."
            );
    }

    private function ensureEditableExtraction(
        Document $document,
        ExtractedDocumentData $extraction
    ): void {
        abort_unless(
            (int) $extraction->document_id === (int) $document->id,
            404
        );

        abort_if(
            in_array($document->status, [
                Document::STATUS_PENDING_REVIEW,
                Document::STATUS_APPROVED,
            ], true),
            403,
            'Dokumen yang sedang dalam review atau sudah disetujui tidak dapat dikoreksi.'
        );

        $latestExtractionId = $document->latestExtraction()
            ->value('id');

        abort_unless(
            (int) $latestExtractionId === (int) $extraction->id,
            409,
            'Versi extraction sudah berubah. Muat ulang halaman dokumen.'
        );
    }
}
