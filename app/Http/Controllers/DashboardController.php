<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentReview;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $isAdministrator = $user->hasRole('administrator');
        $isManager = $user->hasRole('manager');
        $isStaff = $user->hasRole('staff');

        $documentQuery = Document::query();

        if ($isStaff) {
            $documentQuery->where('uploaded_by', $user->id);
        }

        $documentCount = (clone $documentQuery)->count();

        $processingCount = (clone $documentQuery)
            ->whereIn('status', ['uploaded', 'processing'])
            ->count();

        $needsCorrectionCount = (clone $documentQuery)
            ->where('status', 'needs_correction')
            ->count();

        $pendingReviewDocumentCount = (clone $documentQuery)
            ->where('status', 'pending_review')
            ->count();

        $approvedDocumentCount = (clone $documentQuery)
            ->where('status', 'approved')
            ->count();

        $rejectedDocumentCount = (clone $documentQuery)
            ->where('status', 'rejected')
            ->count();

        $failedDocumentCount = (clone $documentQuery)
            ->where('status', 'processing_failed')
            ->count();

        $recentDocuments = (clone $documentQuery)
            ->with([
                'documentType',
                'uploader',
                'file',
            ])
            ->latest()
            ->limit(8)
            ->get();

        $cards = [];

        if ($isAdministrator) {
            $cards = [
                [
                    'title' => 'Total Documents',
                    'value' => $documentCount,
                    'description' => 'All registered documents',
                    'color' => 'indigo',
                ],
                [
                    'title' => 'Processing',
                    'value' => $processingCount,
                    'description' => 'Uploaded or being processed',
                    'color' => 'blue',
                ],
                [
                    'title' => 'Pending Review',
                    'value' => $pendingReviewDocumentCount,
                    'description' => 'Waiting for Manager review',
                    'color' => 'amber',
                ],
                [
                    'title' => 'Approved',
                    'value' => $approvedDocumentCount,
                    'description' => 'Successfully approved',
                    'color' => 'green',
                ],
                [
                    'title' => 'Processing Failed',
                    'value' => $failedDocumentCount,
                    'description' => 'Documents with processing errors',
                    'color' => 'red',
                ],
                [
                    'title' => 'Active Users',
                    'value' => User::where('is_active', true)->count(),
                    'description' => 'Currently active accounts',
                    'color' => 'purple',
                ],
            ];
        } elseif ($isManager) {
            $assignedPendingCount = DocumentReview::query()
                ->where('status', 'pending')
                ->where('assigned_to', $user->id)
                ->count();

            $unassignedPendingCount = DocumentReview::query()
                ->where('status', 'pending')
                ->whereNull('assigned_to')
                ->count();

            $completedReviewCount = DocumentReview::query()
                ->where('assigned_to', $user->id)
                ->whereIn('status', ['approved', 'rejected'])
                ->count();

            $cards = [
                [
                    'title' => 'Assigned Reviews',
                    'value' => $assignedPendingCount,
                    'description' => 'Pending reviews assigned to you',
                    'color' => 'indigo',
                ],
                [
                    'title' => 'Unassigned Reviews',
                    'value' => $unassignedPendingCount,
                    'description' => 'Waiting for reviewer assignment',
                    'color' => 'amber',
                ],
                [
                    'title' => 'Completed Reviews',
                    'value' => $completedReviewCount,
                    'description' => 'Your completed review decisions',
                    'color' => 'green',
                ],
                [
                    'title' => 'Pending Documents',
                    'value' => $pendingReviewDocumentCount,
                    'description' => 'Documents awaiting review',
                    'color' => 'blue',
                ],
                [
                    'title' => 'Approved Documents',
                    'value' => $approvedDocumentCount,
                    'description' => 'Approved documents',
                    'color' => 'green',
                ],
                [
                    'title' => 'Rejected Documents',
                    'value' => $rejectedDocumentCount,
                    'description' => 'Documents requiring correction',
                    'color' => 'red',
                ],
            ];
        } else {
            $cards = [
                [
                    'title' => 'My Documents',
                    'value' => $documentCount,
                    'description' => 'Documents you uploaded',
                    'color' => 'indigo',
                ],
                [
                    'title' => 'Processing',
                    'value' => $processingCount,
                    'description' => 'Waiting or being processed',
                    'color' => 'blue',
                ],
                [
                    'title' => 'Needs Correction',
                    'value' => $needsCorrectionCount,
                    'description' => 'Extraction data needs correction',
                    'color' => 'orange',
                ],
                [
                    'title' => 'Pending Review',
                    'value' => $pendingReviewDocumentCount,
                    'description' => 'Waiting for Manager review',
                    'color' => 'amber',
                ],
                [
                    'title' => 'Approved',
                    'value' => $approvedDocumentCount,
                    'description' => 'Successfully approved',
                    'color' => 'green',
                ],
                [
                    'title' => 'Rejected',
                    'value' => $rejectedDocumentCount,
                    'description' => 'Returned for correction',
                    'color' => 'red',
                ],
            ];
        }

        $pendingReviews = collect();

        if ($isManager) {
            $pendingReviews = DocumentReview::query()
                ->with([
                    'document.documentType',
                    'submitter',
                    'assignee',
                ])
                ->where('status', 'pending')
                ->where(function ($query) use ($user) {
                    $query->where('assigned_to', $user->id)
                        ->orWhereNull('assigned_to');
                })
                ->latest('submitted_at')
                ->limit(5)
                ->get();
        }

        return view('dashboard', [
            'cards' => $cards,
            'recentDocuments' => $recentDocuments,
            'pendingReviews' => $pendingReviews,
            'isAdministrator' => $isAdministrator,
            'isManager' => $isManager,
            'isStaff' => $isStaff,
        ]);
    }
}
