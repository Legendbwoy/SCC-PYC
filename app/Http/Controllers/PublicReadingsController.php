<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Events\Services\LiturgicalCalendarService;
use App\Support\Liturgical\ScriptureTextService;
use App\Support\Security\PycPermission;
use App\Support\Shared\SystemSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PublicReadingsController extends Controller
{
    public function __construct(
        private readonly LiturgicalCalendarService $liturgicalService,
        private readonly ScriptureTextService $scriptureService,
        private readonly SystemSettingService $settingService,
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

        $dateStr = $date->format('Y-m-d');
        $liturgical = $this->liturgicalService->forDate($date);
        $resolvedReadings = $this->scriptureService->resolveForDate($date, (array) ($liturgical['readings'] ?? []));
        $reflectionNote = (string) ($this->settingService->get("readings.reflection.{$dateStr}") ?? '');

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
            'reflectionNote' => $reflectionNote,
            'studyPrompts' => $this->seasonalStudyPrompts((string) ($liturgical['season'] ?? 'Ordinary Time'), $resolvedReadings),
        ]);
    }

    public function saveReflection(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::NotificationsSend->value) || $actor->can(PycPermission::SettingsManage->value),
            403
        );

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'reflection_note' => ['nullable', 'string', 'max:4000'],
        ]);

        $this->settingService->set(
            key: "readings.reflection.{$validated['date']}",
            value: trim((string) ($validated['reflection_note'] ?? '')),
            group: 'readings',
            type: 'string',
            isPublic: true,
            actor: $actor,
        );

        return redirect()
            ->route('readings', ['date' => $validated['date']])
            ->with('status', 'Saved youth reflection & Bible study note.');
    }

    /**
     * @param  array<string, array<string, mixed>>  $readings
     * @return array<int, string>
     */
    private function seasonalStudyPrompts(string $season, array $readings): array
    {
        $gospelCitation = $readings['gospel']['citation'] ?? 'today’s Gospel';
        $firstCitation = $readings['first']['citation'] ?? 'the First Reading';

        $seasonFocus = match ($season) {
            'Advent' => 'How is Christ inviting you to prepare your heart and serve others with watchful hope this Advent?',
            'Lent' => 'What concrete step of prayer, fasting, or charity can you practice this week in response to today’s Word?',
            'Easter' => 'How does the Resurrection of Christ give you courage to witness to your peers at school, work, and church?',
            'Christmas' => 'Where do you recognize the humility and light of Christ Emmanuel in your daily community?',
            default => 'Which single verse from today’s readings speaks most directly to your life as a Catholic youth today?',
        };

        return [
            "Read {$firstCitation} and {$gospelCitation} aloud together. What theme connects God’s promise in the First Reading to Christ’s action in the Gospel?",
            $seasonFocus,
            'As St. Cecilia CYC, what practical act of service or kindness can our ministry or small group carry out this week?',
        ];
    }
}
