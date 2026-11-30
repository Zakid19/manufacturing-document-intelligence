<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workflow\ApproveDocumentReviewRequest;
use App\Http\Requests\Workflow\RejectDocumentReviewRequest;
use App\Models\DocumentApproval;
use App\Models\DocumentReview;
use App\Modules\Workflow\Actions\DecideDocumentReviewAction;
use Illuminate\Http\RedirectResponse;

class ReviewDecisionController extends Controller
{
    public function __construct(
        private readonly DecideDocumentReviewAction $decisionAction
    ) {}

    public function approve(
        ApproveDocumentReviewRequest $request,
        DocumentReview $review
    ): RedirectResponse {
        $this->decisionAction->execute(
            $review,
            $request->user(),
            DocumentApproval::DECISION_APPROVED
        );

        return redirect()
            ->route('reviews.show', $review)
            ->with('success', 'Dokumen berhasil disetujui.');
    }

    public function reject(
        RejectDocumentReviewRequest $request,
        DocumentReview $review
    ): RedirectResponse {
        $this->decisionAction->execute(
            $review,
            $request->user(),
            DocumentApproval::DECISION_REJECTED,
            $request->validated('reason')
        );

        return redirect()
            ->route('reviews.show', $review)
            ->with('success', 'Dokumen berhasil ditolak.');
    }
}
