<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentTypes\StoreDocumentTypeRequest;
use App\Http\Requests\DocumentTypes\UpdateDocumentTypeRequest;
use App\Models\DocumentType;
use App\Modules\Documents\Services\DocumentTypeManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentTypeController extends Controller
{
    public function __construct(
        private readonly DocumentTypeManagementService $service
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeManagement();

        $documentTypes = DocumentType::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($request->input('status') === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($request->input('status') === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('document-types.index', compact('documentTypes'));
    }

    public function create(): View
    {
        $this->authorizeManagement();

        return view('document-types.create');
    }

    public function store(
        StoreDocumentTypeRequest $request
    ): RedirectResponse {
        $documentType = $this->service->create(
            $request->validated()
        );

        return redirect()
            ->route('document-types.index')
            ->with(
                'success',
                "Document type {$documentType->name} berhasil dibuat."
            );
    }

    public function edit(DocumentType $documentType): View
    {
        $this->authorizeManagement();

        return view('document-types.edit', compact('documentType'));
    }

    public function update(
        UpdateDocumentTypeRequest $request,
        DocumentType $documentType
    ): RedirectResponse {
        $documentType = $this->service->update(
            $documentType,
            $request->validated()
        );

        return redirect()
            ->route('document-types.index')
            ->with(
                'success',
                "Document type {$documentType->name} berhasil diperbarui."
            );
    }

    public function activate(DocumentType $documentType): RedirectResponse
    {
        $this->authorizeManagement();

        $this->service->activate($documentType);

        return redirect()
            ->route('document-types.index')
            ->with('success', 'Document type berhasil diaktifkan.');
    }

    public function deactivate(DocumentType $documentType): RedirectResponse
    {
        $this->authorizeManagement();

        $this->service->deactivate($documentType);

        return redirect()
            ->route('document-types.index')
            ->with('success', 'Document type berhasil dinonaktifkan.');
    }

    private function authorizeManagement(): void
    {
        abort_unless(
            request()->user()?->can('document_types.manage'),
            403
        );
    }
}
