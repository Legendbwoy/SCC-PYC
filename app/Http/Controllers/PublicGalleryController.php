<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Events\Models\PycEvent;
use App\Support\Media\MediaManagementService;
use App\Support\Media\Models\MediaAsset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicGalleryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $type = $request->string('type')->trim()->toString();
        $eventFilter = $request->string('event_id')->trim()->toString();

        $assets = collect();
        $events = collect();

        if (Schema::hasTable('media_assets')) {
            $query = MediaAsset::query()
                ->with('event')
                ->where('is_public', true)
                ->orderByDesc('is_featured')
                ->latest('id');

            if ($type === 'photos') {
                $query->whereNull('external_url')
                    ->where(function ($q): void {
                        $q->whereNull('mime_type')->orWhere('mime_type', 'not like', 'video/%');
                    });
            } elseif ($type === 'videos') {
                $query->where(function ($q): void {
                    $q->whereNotNull('external_url')->orWhere('mime_type', 'like', 'video/%');
                });
            }

            if ($eventFilter === 'general') {
                $query->whereNull('event_id');
            } elseif ($eventFilter !== '' && ctype_digit($eventFilter)) {
                $query->where('event_id', (int) $eventFilter);
            }

            $assets = $query->paginate(16)->withQueryString();

            $events = PycEvent::query()
                ->whereHas('galleryPhotos', fn ($q) => $q->where('is_public', true))
                ->orderByDesc('starts_at')
                ->get(['id', 'title', 'starts_at']);
        }

        return view('gallery', [
            'assets' => $assets,
            'events' => $events,
            'filters' => [
                'type' => $type,
                'event_id' => $eventFilter,
            ],
        ]);
    }

    public function download(MediaAsset $mediaAsset, MediaManagementService $mediaService): StreamedResponse|RedirectResponse
    {
        abort_unless($mediaAsset->is_public, 404);

        if ($mediaAsset->isExternalVideo()) {
            return redirect()->away((string) $mediaAsset->external_url);
        }

        try {
            return $mediaService->streamDownload($mediaAsset);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['gallery' => $e->getMessage()]);
        }
    }

    public function downloadBulk(Request $request, MediaManagementService $mediaService): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'asset_ids' => ['nullable', 'array', 'max:50'],
            'asset_ids.*' => ['integer'],
            'event_id' => ['nullable', 'integer'],
        ]);

        $query = MediaAsset::query()
            ->with('event')
            ->where('is_public', true)
            ->whereNull('external_url')
            ->latest('id');

        if (! empty($validated['asset_ids'])) {
            $query->whereIn('id', array_map('intval', $validated['asset_ids']));
        } elseif (! empty($validated['event_id'])) {
            $query->where('event_id', (int) $validated['event_id']);
        }

        $assets = $query->limit(50)->get();

        try {
            $zipPath = $mediaService->buildBulkZip($assets);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['gallery' => $e->getMessage()]);
        }

        $zipName = 'scc-cyc-gallery-'.now()->format('Ymd-His').'.zip';

        return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
    }
}
