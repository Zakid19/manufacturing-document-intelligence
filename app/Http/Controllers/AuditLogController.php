<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display searchable and filterable audit log records.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'event' => ['nullable', 'string', 'max:100'],
            'subject_type' => ['nullable', 'string', 'max:150'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        if (
            ! empty($validated['start_date'])
            && ! empty($validated['end_date'])
            && $validated['end_date'] < $validated['start_date']
        ) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        $filters = array_filter(
            $validated,
            static fn($value) => $value !== null && $value !== ''
        );

        $query = AuditLog::query()
            ->with('actor');

        if (! empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        if (! empty($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        if (! empty($filters['subject_type'])) {
            $query->where(
                'subject_type',
                'like',
                '%' . $filters['subject_type'] . '%'
            );
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('description', 'like', '%' . $search . '%')
                    ->orWhere('event', 'like', '%' . $search . '%')
                    ->orWhere('subject_type', 'like', '%' . $search . '%')
                    ->orWhere('ip_address', 'like', '%' . $search . '%');

                if (ctype_digit($search)) {
                    $builder->orWhere('subject_id', (int) $search);
                }

                $builder->orWhereHas('actor', function ($actorQuery) use ($search) {
                    $actorQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            });
        }

        $logs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $events = AuditLog::query()
            ->whereNotNull('event')
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        return view('audit-logs.index', [
            'logs' => $logs,
            'events' => $events,
            'filters' => $validated,
        ]);
    }
}
