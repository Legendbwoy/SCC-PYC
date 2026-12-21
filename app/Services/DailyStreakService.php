<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\UserDailyCheckin;
use App\Models\UserStreak;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DailyStreakService
{
    public const VALID_SOURCES = ['game', 'readings', 'rosary', 'angelus', 'prayer_wall'];

    /**
     * Record a daily faith activity and update continual streak + bonus points.
     *
     * @return array<string, mixed>
     */
    public function recordActivity(User $user, string $source): array
    {
        if (! Schema::hasTable('user_streaks') || ! Schema::hasTable('user_daily_checkins')) {
            return $this->emptySummary();
        }

        if (! in_array($source, self::VALID_SOURCES, true)) {
            return $this->summaryForUser($user);
        }

        $now = now('Africa/Accra');
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $twoDaysAgo = $now->copy()->subDays(2)->toDateString();
        $currentMonth = $now->format('Y-m');

        $awarded = DB::transaction(function () use ($user, $source, $today, $yesterday, $twoDaysAgo, $currentMonth): array {
            $streak = UserStreak::query()->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $streak) {
                $streak = UserStreak::query()->create([
                    'user_id' => $user->id,
                    'current_streak' => 0,
                    'longest_streak' => 0,
                    'streak_freezes_left' => 1,
                    'last_freeze_month' => $currentMonth,
                    'total_streak_points' => 0,
                ]);
            }

            if ($streak->last_freeze_month !== $currentMonth) {
                $streak->streak_freezes_left = max(1, (int) $streak->streak_freezes_left);
                $streak->last_freeze_month = $currentMonth;
            }

            $alreadySourceToday = UserDailyCheckin::query()
                ->where('user_id', $user->id)
                ->where('activity_date', $today)
                ->where('source', $source)
                ->exists();

            if ($alreadySourceToday) {
                $streak->save();

                return ['points_awarded' => 0, 'freeze_used' => false, 'new_day' => false];
            }

            $anyToday = UserDailyCheckin::query()
                ->where('user_id', $user->id)
                ->where('activity_date', $today)
                ->exists();

            $freezeUsed = false;
            $lastDate = $streak->last_activity_date?->toDateString();

            if (! $anyToday) {
                if ($lastDate === $yesterday) {
                    $streak->current_streak = ((int) $streak->current_streak) + 1;
                } elseif ($lastDate === $twoDaysAgo && (int) $streak->streak_freezes_left > 0) {
                    $streak->streak_freezes_left = ((int) $streak->streak_freezes_left) - 1;
                    $streak->current_streak = ((int) $streak->current_streak) + 1;
                    $freezeUsed = true;
                } elseif ($lastDate !== $today) {
                    $streak->current_streak = 1;
                }

                $streak->longest_streak = max((int) $streak->longest_streak, (int) $streak->current_streak);
                $streak->last_activity_date = $today;
                $points = min(50, 10 + max(0, (int) $streak->current_streak - 1) * 5);
            } else {
                $points = 5;
            }

            UserDailyCheckin::query()->create([
                'user_id' => $user->id,
                'activity_date' => $today,
                'source' => $source,
                'points_awarded' => $points,
            ]);

            $streak->total_streak_points = ((int) $streak->total_streak_points) + $points;
            $streak->save();

            return ['points_awarded' => $points, 'freeze_used' => $freezeUsed, 'new_day' => ! $anyToday];
        });

        return array_merge($this->summaryForUser($user), $awarded);
    }

    /**
     * @return array<string, mixed>
     */
    public function summaryForUser(User $user): array
    {
        if (! Schema::hasTable('user_streaks') || ! Schema::hasTable('user_daily_checkins')) {
            return $this->emptySummary();
        }

        $now = now('Africa/Accra');
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $twoDaysAgo = $now->copy()->subDays(2)->toDateString();

        $streak = UserStreak::query()->where('user_id', $user->id)->first();
        $todaySources = UserDailyCheckin::query()
            ->where('user_id', $user->id)
            ->where('activity_date', $today)
            ->pluck('source')
            ->all();

        $current = (int) ($streak?->current_streak ?? 0);
        $lastDate = $streak?->last_activity_date?->toDateString();
        $freezes = (int) ($streak?->streak_freezes_left ?? 1);

        // If user missed more than 1 day (or missed 1 day with 0 freezes), effective active streak is 0 until they check in
        $isAlive = $lastDate === $today
            || $lastDate === $yesterday
            || ($lastDate === $twoDaysAgo && $freezes > 0);

        $effectiveStreak = $isAlive ? $current : 0;

        return [
            'current_streak' => $effectiveStreak,
            'longest_streak' => (int) ($streak?->longest_streak ?? 0),
            'streak_freezes_left' => $freezes,
            'total_streak_points' => (int) ($streak?->total_streak_points ?? 0),
            'checked_in_today' => $todaySources !== [],
            'today_sources' => $todaySources,
            'next_bonus_points' => $todaySources === []
                ? min(50, 10 + $effectiveStreak * 5)
                : 5,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(): array
    {
        return [
            'current_streak' => 0,
            'longest_streak' => 0,
            'streak_freezes_left' => 1,
            'total_streak_points' => 0,
            'checked_in_today' => false,
            'today_sources' => [],
            'next_bonus_points' => 10,
        ];
    }
}
