<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        [$query, $filters] = $this->filteredQuery($request);

        return view('admin.audit-logs.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'selectedCategory' => $filters['category'],
            'search' => $filters['q'],
            'filters' => $filters,
            'actors' => User::query()->orderBy('name')->get(['id', 'name']),
            'categories' => ['security', 'users', 'settings', 'membership', 'finance', 'notifications', 'events', 'payments'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', AuditLog::class);

        [$query] = $this->filteredQuery($request);
        $filename = 'cyc-audit-logs-'.now('Africa/Accra')->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['ID', 'Timestamp (Accra)', 'Category', 'Event', 'Actor', 'Description', 'IP Address']);
            $query->chunk(250, static function ($rows) use ($out): void {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->id,
                        $row->created_at?->timezone('Africa/Accra')->format('Y-m-d H:i:s') ?? '',
                        $row->category,
                        $row->event,
                        $row->actor?->name ?? 'System',
                        $row->description,
                        $row->ip_address ?? '',
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: Builder<AuditLog>, 1: array<string, mixed>}
     */
    private function filteredQuery(Request $request): array
    {
        $category = $request->string('category')->trim()->toString();
        $search = $request->string('q')->trim()->toString();
        $actorId = $request->integer('actor_id');
        $from = $request->string('from')->trim()->toString();
        $to = $request->string('to')->trim()->toString();

        $query = AuditLog::query()->with('actor')->latest('created_at');

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($actorId > 0) {
            $query->where('actor_id', $actorId);
        }

        if ($from !== '') {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(static function ($builder) use ($escaped): void {
                $builder->where('event', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        return [$query, [
            'category' => $category,
            'q' => $search,
            'actor_id' => $actorId,
            'from' => $from,
            'to' => $to,
        ]];
    }
}
