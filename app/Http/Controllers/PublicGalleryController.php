<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Events\Models\PycEvent;
use App\Support\Media\Models\MediaAsset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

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
}
