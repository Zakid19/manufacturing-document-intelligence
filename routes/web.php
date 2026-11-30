<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentProcessingStatusController;
use App\Http\Controllers\DocumentPreviewController;
use App\Http\Controllers\DocumentReviewSubmissionController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\ExtractionCorrectionController;
use App\Http\Controllers\ReviewDecisionController;
use App\Http\Controllers\ReviewDetailController;
use App\Http\Controllers\ReviewQueueController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Reports\ReportController;
use App\Models\Document;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'active'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('users')
        ->name('users.')
        ->controller(UserController::class)
        ->group(function () {

            Route::get('/', 'index')
                ->middleware('permission:users.view')
                ->name('index');

            Route::get('/create', 'create')
                ->middleware('permission:users.create')
                ->name('create');

            Route::post('/', 'store')
                ->middleware('permission:users.create')
                ->name('store');

            Route::get('/{user}/edit', 'edit')
                ->middleware('permission:users.update')
                ->name('edit');

            Route::put('/{user}', 'update')
                ->middleware('permission:users.update')
                ->name('update');

            Route::post('/{user}/activate', 'activate')
                ->middleware('permission:users.update')
                ->name('activate');

            Route::post('/{user}/deactivate', 'deactivate')
                ->middleware('permission:users.deactivate')
                ->name('deactivate');
        });

    /*
    |--------------------------------------------------------------------------
    | Document Type Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('document-types')
        ->name('document-types.')
        ->controller(DocumentTypeController::class)
        ->middleware('permission:document_types.manage')
        ->group(function () {

            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{documentType}/edit', 'edit')->name('edit');
            Route::put('/{documentType}', 'update')->name('update');

            Route::post('/{documentType}/activate')
                ->name('activate');

            Route::post('/{documentType}/deactivate')
                ->name('deactivate');
        });

    /*
    |--------------------------------------------------------------------------
    | Review Queue & Assignment
    |--------------------------------------------------------------------------
    */

    Route::get('/reviews', [
        ReviewQueueController::class,
        'index',
    ])
        ->middleware('permission:reviews.view_all')
        ->name('reviews.index');

    Route::post('/reviews/{review}/assign', [
        ReviewQueueController::class,
        'assign',
    ])
        ->middleware('permission:reviews.assign')
        ->whereNumber('review')
        ->name('reviews.assign');

    /*
    |--------------------------------------------------------------------------
    | Review Detail
    |--------------------------------------------------------------------------
    */

    Route::get('/reviews/{review}', [
        ReviewDetailController::class,
        'show',
    ])
        ->middleware('permission:reviews.view_all')
        ->whereNumber('review')
        ->name('reviews.show');

    /*
    |--------------------------------------------------------------------------
    | Review Approval & Rejection
    |--------------------------------------------------------------------------
    */

    Route::post('/reviews/{review}/approve', [
        ReviewDecisionController::class,
        'approve',
    ])
        ->middleware('permission:reviews.approve')
        ->whereNumber('review')
        ->name('reviews.approve');

    Route::post('/reviews/{review}/reject', [
        ReviewDecisionController::class,
        'reject',
    ])
        ->middleware('permission:reviews.reject')
        ->whereNumber('review')
        ->name('reviews.reject');

    /*
    |--------------------------------------------------------------------------
    | Document Management
    |--------------------------------------------------------------------------
    */

    Route::get('/documents', [
        DocumentController::class,
        'index',
    ])
        ->middleware('can:viewAny,' . Document::class)
        ->name('documents.index');

    /*
    |--------------------------------------------------------------------------
    | Document Upload
    |--------------------------------------------------------------------------
    */

    Route::get('/documents/create', [
        DocumentController::class,
        'create',
    ])
        ->middleware('permission:documents.upload')
        ->name('documents.create');

    Route::post('/documents', [
        DocumentController::class,
        'store',
    ])
        ->middleware('permission:documents.upload')
        ->name('documents.store');

    /*
    |--------------------------------------------------------------------------
    | Document Processing
    |--------------------------------------------------------------------------
    */

    Route::post('/documents/{document}/process', [
        DocumentController::class,
        'process',
    ])
        ->middleware('can:process,document')
        ->whereNumber('document')
        ->name('documents.process');

    /*
    |--------------------------------------------------------------------------
    | Live Document Processing Status
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/documents/{document}/processing-status',
        DocumentProcessingStatusController::class
    )
        ->middleware('can:view,document')
        ->whereNumber('document')
        ->name('documents.processing-status');

    /*
    |--------------------------------------------------------------------------
    | Extraction Correction
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/documents/{document}/extractions/{extraction}/edit',
        [ExtractionCorrectionController::class, 'edit']
    )
        ->middleware('can:correctExtraction,document')
        ->whereNumber('document')
        ->whereNumber('extraction')
        ->name('documents.extractions.edit');

    Route::put(
        '/documents/{document}/extractions/{extraction}',
        [ExtractionCorrectionController::class, 'update']
    )
        ->middleware('can:correctExtraction,document')
        ->whereNumber('document')
        ->whereNumber('extraction')
        ->name('documents.extractions.update');

    /*
    |--------------------------------------------------------------------------
    | Document Review Submission
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/documents/{document}/submit-review',
        [DocumentReviewSubmissionController::class, 'store']
    )
        ->middleware([
            'permission:reviews.submit',
            'can:view,document',
        ])
        ->whereNumber('document')
        ->name('documents.submit-review');

    /*
    |--------------------------------------------------------------------------
    | Private Document Preview
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/documents/{document}/preview',
        DocumentPreviewController::class
    )
        ->middleware('can:view,document')
        ->whereNumber('document')
        ->name('documents.preview');

    /*
    |--------------------------------------------------------------------------
    | Private Document Download
    |--------------------------------------------------------------------------
    */

    Route::get('/documents/{document}/download', [
        DocumentController::class,
        'download',
    ])
        ->middleware('can:view,document')
        ->whereNumber('document')
        ->name('documents.download');

    /*
    |--------------------------------------------------------------------------
    | Document Detail
    |--------------------------------------------------------------------------
    */

    Route::get('/documents/{document}', [
        DocumentController::class,
        'show',
    ])
        ->middleware('can:view,document')
        ->whereNumber('document')
        ->name('documents.show');

    /*
    |--------------------------------------------------------------------------
    | Reporting & Statistics
    |--------------------------------------------------------------------------
    */

    Route::prefix('reports')
        ->name('reports.')
        ->controller(ReportController::class)
        ->middleware('permission:reports.view')
        ->group(function () {

            Route::get('/', 'index')
                ->name('index');

            Route::get('/approvals', 'approvals')
                ->name('approvals');

            /*
            |--------------------------------------------------------------------------
            | CSV Export
            |--------------------------------------------------------------------------
            */

            Route::get('/export', 'export')
                ->middleware('permission:reports.export')
                ->name('export');
        });

    /*
    |--------------------------------------------------------------------------
    | Audit Log Viewer
    |--------------------------------------------------------------------------
    */

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit-logs.index');
});

require __DIR__ . '/auth.php';
