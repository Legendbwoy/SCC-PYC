<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DailyStreakService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DailyStreakController extends Controller
{
    public function status(Request $request, DailyStreakService $streakService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'streak' => $streakService->summaryForUser($user),
        ]);
    }

    public function checkIn(Request $request, DailyStreakService $streakService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'source' => ['required', 'string', Rule::in(DailyStreakService::VALID_SOURCES)],
        ]);

        $result = $streakService->recordActivity($user, $validated['source']);

        return response()->json([
            'ok' => true,
            'streak' => $result,
        ]);
    }

    public function dismissRollout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'version' => ['required', 'string', 'max:40'],
        ]);

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'seen_rollout_version')) {
            $user->forceFill([
                'seen_rollout_version' => trim((string) $validated['version']),
            ])->save();
        }

        return response()->json(['ok' => true]);
    }
}
