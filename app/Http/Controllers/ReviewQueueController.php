<?php

namespace App\Http\Controllers;

use App\Http\Requests\Workflow\AssignDocumentReviewRequest;
use App\Models\DocumentReview;
use App\Models\User;
use App\Modules\Workflow\Actions\AssignDocumentReviewAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewQueueController extends Controller
{
    public function __construct(
        private readonly AssignDocumentReviewAction $assignReviewAction
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],
            'assignment' => [
                'nullable',
                'in:all,assigned,unassigned',
            ],
        ]);

        $query = DocumentReview::query()
            ->where('status', DocumentReview::STATUS_PENDING)
            ->with([
                'document.documentType',
                'document.file',
                'submitter:id,name,email',
                'assignee:id,name,email',
                'extractedDocumentData',
            ]);

        if (! empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($builder) use ($search) {
                $builder
                    ->whereHas('document', function ($documentQuery) use ($search) {
                        $documentQuery
                            ->where('document_code', 'like', "%{$search}%")
                            ->orWhereHas('file', function ($fileQuery) use ($search) {
                                $fileQuery->where(
                                    'original_filename',
                                    'like',
                                    "%{$search}%"
                                );
                            });
                    })
                    ->orWhereHas('submitter', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('assignee', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $assignment = $validated['assignment'] ?? 'all';

        if ($assignment === 'assigned') {
            $query->whereNotNull('assigned_to');
        } elseif ($assignment === 'unassigned') {
            $query->whereNull('assigned_to');
        }

        $reviews = $query
            ->orderByRaw('assigned_to IS NOT NULL ASC')
            ->orderBy('submitted_at')
            ->paginate(15)
            ->withQueryString();

        $managers = User::query()
            ->where('is_active', true)
            ->role('manager')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
            ]);

        $pendingCount = DocumentReview::query()
            ->where('status', DocumentReview::STATUS_PENDING)
            ->count();

        $unassignedCount = DocumentReview::query()
            ->where('status', DocumentReview::STATUS_PENDING)
            ->whereNull('assigned_to')
            ->count();

        $assignedCount = DocumentReview::query()
            ->where('status', DocumentReview::STATUS_PENDING)
            ->whereNotNull('assigned_to')
            ->count();

        return view('reviews.index', compact(
            'reviews',
            'managers',
            'pendingCount',
            'unassignedCount',
            'assignedCount',
            'assignment'
        ));
    }

    public function assign(
        AssignDocumentReviewRequest $request,
        DocumentReview $review
    ): RedirectResponse {
        $manager = User::query()
            ->findOrFail($request->validated('manager_id'));

        $this->assignReviewAction->execute(
            $review,
            $manager,
            $request->user()
        );

        return redirect()
            ->route('reviews.index', $request->only([
                'search',
                'assignment',
                'page',
            ]))
            ->with(
                'success',
                "Review round #{$review->review_round} berhasil ditugaskan kepada {$manager->name}."
            );
    }
}
