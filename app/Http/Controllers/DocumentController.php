<?php

namespace App\Http\Controllers;

use App\Http\Requests\Documents\StoreDocumentRequest;
use App\Models\Document;
use App\Models\DocumentDuplicateCandidate;
use App\Models\DocumentType;
use App\Modules\Documents\Services\DocumentDownloadService;
use App\Modules\Documents\Services\DocumentUploadService;
use App\Modules\Processing\Actions\QueueDocumentProcessingAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentUploadService $uploadService,
        private readonly DocumentDownloadService $downloadService,
        private readonly QueueDocumentProcessingAction $queueProcessingAction
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Document::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'document_type_id' => [
                'nullable',
                'integer',
                'exists:document_types,id',
            ],
            'status' => [
                'nullable',
                'string',
                'in:uploaded,processing,extracted,needs_correction,ready_for_review,pending_review,approved,rejected,processing_failed',
            ],
            'sort' => [
                'nullable',
                'in:created_at,document_code,status',
            ],
            'direction' => [
                'nullable',
                'in:asc,desc',
            ],
        ]);

        $query = Document::query()
            ->with([
                'documentType',
                'uploader',
                'file',
                'latestProcessingAttempt',
                'latestExtraction',
            ]);

        if (! $request->user()->can('documents.view_all')) {
            $query->where(
                'uploaded_by',
                $request->user()->id
            );
        }

        if (! empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where(
                        'document_code',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas('file', function ($fileQuery) use ($search) {
                        $fileQuery->where(
                            'original_filename',
                            'like',
                            "%{$search}%"
                        );
                    });
            });
        }

        if (! empty($validated['document_type_id'])) {
            $query->where(
                'document_type_id',
                $validated['document_type_id']
            );
        }

        if (! empty($validated['status'])) {
            $query->where(
                'status',
                $validated['status']
            );
        }

        $sort = $validated['sort'] ?? 'created_at';
        $direction = $validated['direction'] ?? 'desc';

        $documents = $query
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        $documentTypes = DocumentType::query()
            ->orderBy('name')
            ->get();

        $statuses = [
            Document::STATUS_UPLOADED => 'Uploaded',
            Document::STATUS_PROCESSING => 'Processing',
            Document::STATUS_EXTRACTED => 'Extracted',
            Document::STATUS_NEEDS_CORRECTION => 'Needs Correction',
            Document::STATUS_READY_FOR_REVIEW => 'Ready for Review',
            Document::STATUS_PENDING_REVIEW => 'Pending Review',
            Document::STATUS_APPROVED => 'Approved',
            Document::STATUS_REJECTED => 'Rejected',
            Document::STATUS_PROCESSING_FAILED => 'Processing Failed',
        ];

        return view('documents.index', compact(
            'documents',
            'documentTypes',
            'statuses'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Document::class);

        $documentTypes = DocumentType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view(
            'documents.create',
            compact('documentTypes')
        );
    }

    public function store(
        StoreDocumentRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        $document = $this->uploadService->upload(
            $request->user(),
            (int) $data['document_type_id'],
            $request->file('file')
        );

        return redirect()
            ->route('documents.create')
            ->with(
                'success',
                "Dokumen {$document->document_code} berhasil diunggah."
            )
            ->with(
                'uploaded_document_id',
                $document->id
            )
            ->with(
                'uploaded_document_code',
                $document->document_code
            );
    }

    public function process(
        Request $request,
        Document $document
    ): RedirectResponse {
        $attempt = $this->queueProcessingAction->execute(
            $document,
            $request->user()
        );

        return redirect()
            ->route('documents.show', $document)
            ->with(
                'success',
                "Permintaan pemrosesan dokumen {$document->document_code} telah diterima. "
                    . "Processing attempt #{$attempt->attempt_number} "
                    . "berstatus {$attempt->status}."
            );
    }

    public function show(Document $document): View
    {
        $this->authorize('view', $document);

        $document->load([
            'documentType',
            'uploader',
            'file',
            'latestProcessingAttempt',
            'latestExtraction',
            'latestReview',
            'latestVerifiedDocument.items',
            'latestVerifiedDocument.approval.reviewer',
            'latestVerifiedDocument.extractedDocumentData',
            'processingAttempts' => function ($query) {
                $query
                    ->with('logs')
                    ->orderByDesc('attempt_number');
            },
        ]);

        $duplicateCandidates = DocumentDuplicateCandidate::query()
            ->where(function ($query) use ($document) {
                $query
                    ->where('document_id', $document->id)
                    ->orWhere(
                        'candidate_document_id',
                        $document->id
                    );
            })
            ->with([
                'document:id,document_code',
                'candidateDocument:id,document_code',
                'reviewer:id,name',
            ])
            ->latest()
            ->get();

        return view('documents.show', compact(
            'document',
            'duplicateCandidates'
        ));
    }

    public function download(
        Document $document
    ): StreamedResponse {
        $this->authorize('view', $document);

        $document->loadMissing('file');

        abort_unless(
            $document->file !== null,
            404,
            'Document file not found.'
        );

        try {
            return $this->downloadService->download(
                $document->file
            );
        } catch (Throwable $exception) {
            report($exception);

            abort(
                500,
                'Document file could not be delivered because its integrity could not be verified.'
            );
        }
    }
}
