<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Modules\Workflow\Actions\SubmitDocumentForReviewAction;
use Illuminate\Http\RedirectResponse;

class DocumentReviewSubmissionController extends Controller
{
    public function __construct(
        private readonly SubmitDocumentForReviewAction $submitAction
    ) {}

    public function store(Document $document): RedirectResponse
    {
        $this->authorize('view', $document);

        $review = $this->submitAction->execute(
            $document,
            request()->user()
        );

        return redirect()
            ->route('documents.show', $document)
            ->with(
                'success',
                "Dokumen berhasil diajukan untuk review. Review round #{$review->review_round}."
            );
    }
}
