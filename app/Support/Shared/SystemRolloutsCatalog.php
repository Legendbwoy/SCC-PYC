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
            'version' => '2026.12.20-2',
            'released_at' => 'December 20, 2026',
            'title' => "What's New on CYC Portal",
            'subtitle' => 'Fresh features and upgrades rolled out for St. Cecilia Church Youth Council.',
            'items' => [
                [
                    'badge' => 'New',
                    'title' => 'Priest Portal & Prayer Intention Acknowledgements',
                    'description' => 'Submit public or private pastoral prayer intentions anytime and see when a Parish Priest acknowledges and prays for them.',
                    'url' => '/prayer-wall',
                ],
                [
                    'badge' => 'New',
                    'title' => 'Priest & Youth Direct Chat',
                    'description' => 'Select a Parish Priest for private spiritual direction or message fellow CYC members directly inside the portal.',
                    'url' => '/chat',
                ],
                [
                    'badge' => 'New',
                    'title' => 'Youth Prayer Wall & Monthly Society Cup',
                    'description' => 'Share prayer intentions (even anonymously), tap "I Prayed" for friends, and track your Society Cup standings.',
                    'url' => '/prayer-wall',
                ],
                [
                    'badge' => 'New',
                    'title' => 'CYC Youth Talent Directory & Digital QR Pass',
                    'description' => 'Discover skills & talents across the church and flash your personal QR Pass on your Digital Membership Card.',
                    'url' => '/talent-directory',
                ],
                [
                    'badge' => 'Upgraded',
                    'title' => 'Ghana Catholic Hymnal & 4,000+ Trivia Bank',
                    'description' => 'Expanded Ghana Catholic Hymnal classics plus Multiplayer Quiz Rooms with Turn-Based mode, Replies, Threads & @Mentions.',
                    'url' => '/books',
                ],
                [
                    'badge' => 'Security',
                    'title' => '4/6-Digit Security PIN 2FA & Instant Profile Edits',
                    'description' => 'Set a personal 4 or 6-digit login PIN in Settings, and update your personal profile details or photo instantly.',
                    'url' => '/profile/security',
                ],
                [
                    'badge' => 'UI',
                    'title' => 'Glassmorphic Mobile App Experience (PWA)',
                    'description' => 'Cleaner mobile card views, tap-to-view details, frosted glass UI, and 1-tap "Install CYC App" support.',
                ],
            ],
        ];
    }
}
