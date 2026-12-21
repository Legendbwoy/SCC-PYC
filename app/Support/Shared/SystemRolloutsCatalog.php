<?php

declare(strict_types=1);

namespace App\Support\Shared;

class SystemRolloutsCatalog
{
    /**
     * Bump `version` whenever new features or rollouts are deployed so users see the What's New modal once.
     *
     * @return array{
     *     version: string,
     *     released_at: string,
     *     title: string,
     *     subtitle: string,
     *     items: list<array{badge: string, title: string, description: string, url?: string}>
     * }
     */
    public static function latest(): array
    {
        return [
            'version' => '2026.12.21',
            'released_at' => 'December 21, 2026',
            'title' => "What's New on CYC Portal",
            'subtitle' => 'New Daily Faith Streaks, Mobile App UI/UX, and Financial Upgrades for St. Cecilia CYC.',
            'items' => [
                [
                    'badge' => 'New',
                    'title' => 'Daily Continual Faith Streaks & Streak Shield',
                    'description' => 'Build your daily streak across Games, Daily Readings, Rosary, Angelus, and Prayer Wall — with escalating bonus points and 1 monthly Streak Shield.',
                    'url' => '/games',
                ],
                [
                    'badge' => 'Upgraded',
                    'title' => 'Native Mobile App UI/UX & Quick App Launcher',
                    'description' => 'Sticky app bars, horizontal snap-scroll KPI cards, segmented zero-scroll Games Arena, and a 1-tap More App Grid.',
                    'url' => '/dashboard',
                ],
                [
                    'badge' => 'Finance',
                    'title' => 'Event & Non-Event Budgets, Receipt Uploads & Exports',
                    'description' => 'Create Event or Non-Event budgets, attach vendor receipts to expenses, spot overrun warnings, and export Budget Reconciliation PDF/CSVs.',
                ],
                [
                    'badge' => 'Finance',
                    'title' => 'Pending Cash Edit/Retract & Receipt Verification',
                    'description' => 'Edit or retract unapproved cash entries before checker sign-off, record Cash-to-Bank deposits, and verify official receipts online.',
                ],
                [
                    'badge' => 'Fellowship',
                    'title' => 'CYC Secret Santa Draw & QR Receipt',
                    'description' => 'Join the Christmas Secret Santa draw, lock your lucky number, and reveal who you are gifting.',
                ],
            ],
        ];
    }
}
