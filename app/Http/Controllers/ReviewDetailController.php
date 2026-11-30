<?php

namespace App\Http\Controllers;

use App\Models\DocumentReview;
use Illuminate\View\View;

class ReviewDetailController extends Controller
{
    public function show(DocumentReview $review): View
    {
        $review->load([
            'document.documentType',
            'document.file',
            'submitter:id,name,email',
            'assignee:id,name,email',

            'extractedDocumentData.creator:id,name,email',
            'extractedDocumentData.items',
            'extractedDocumentData.fieldEvidence',
            'extractedDocumentData.validations',

            'approval.reviewer:id,name,email',
            'approval.verifiedDocument.documentType',
            'approval.verifiedDocument.items',
        ]);

        $document = $review->document;
        $extraction = $review->extractedDocumentData;

        abort_unless($document && $extraction, 404);

        abort_unless(
            (int) $extraction->document_id === (int) $document->id,
            404
        );

        $verifiedSnapshot = $review->approval?->verifiedDocument;

        return view('reviews.show', [
            'review' => $review,
            'document' => $document,
            'extraction' => $extraction,
            'verifiedSnapshot' => $verifiedSnapshot,
        ]);
    }
}
