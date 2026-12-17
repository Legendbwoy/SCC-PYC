<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Events\Models\PycEvent;
use App\Modules\Events\Services\LiturgicalCalendarService;
use App\Support\Liturgical\ScriptureTextService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicReadingsController extends Controller
{
    public function __construct(
        private readonly LiturgicalCalendarService $liturgicalService,
        private readonly ScriptureTextService $scriptureService,
    ) {}

    public function __invoke(Request $request): View
    {
        $dateParam = $request->string('date')->trim()->toString();

        try {
            $date = $dateParam !== ''
                ? CarbonImmutable::parse($dateParam, 'Africa/Accra')->startOfDay()
                : CarbonImmutable::now('Africa/Accra')->startOfDay();
        } catch (\Throwable) {
            $date = CarbonImmutable::now('Africa/Accra')->startOfDay();
        }

        $liturgical = $this->liturgicalService->forDate($date);
        $resolvedReadings = $this->scriptureService->resolveForDate($date, (array) ($liturgical['readings'] ?? []));

        $dayEvents = Schema::hasTable('events')
            ? PycEvent::query()
                ->where('status', '!=', 'cancelled')
                ->whereBetween('starts_at', [$date->startOfDay(), $date->endOfDay()])
                ->orderBy('starts_at')
                ->get()
            : collect();

        return view('readings', [
            'date' => $date,
            'prevDate' => $date->subDay()->format('Y-m-d'),
            'nextDate' => $date->addDay()->format('Y-m-d'),
            'liturgical' => $liturgical,
            'readings' => $resolvedReadings,
            'dayEvents' => $dayEvents,
        ]);
    }
}
