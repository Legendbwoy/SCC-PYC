<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Models\User;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Support\Shared\SystemSettingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiturgicalDuty extends Model
{
    protected $fillable = [
        'society_id',
        'event_id',
        'service_date',
        'service_category',
        'service_title',
        'role_type',
        'duty_position',
        'member_id',
        'notes',
        'notified_at',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MemberGroup, $this>
     */
    public function society(): BelongsTo
    {
        return $this->belongsTo(MemberGroup::class, 'society_id');
    }

    /**
     * @return BelongsTo<PycEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(PycEvent::class, 'event_id');
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function serviceCategoryLabel(): string
    {
        return match ($this->service_category) {
            'sunday_mass' => 'Sunday Mass',
            'weekday_mass' => 'Weekday Mass',
            'special_event' => 'Church Event',
            'feast_solemnity' => 'Feast / Solemnity',
            default => ucfirst(str_replace('_', ' ', (string) $this->service_category)),
        };
    }

    public function roleLabel(): string
    {
        if (! empty($this->duty_position)) {
            return (string) $this->duty_position;
        }

        return match ($this->role_type) {
            'first_reading' => 'First Reading (Lector)',
            'second_reading' => 'Second Reading (Lector)',
            'psalm_cantor' => 'Responsorial Psalm (Cantor)',
            'knolta_server' => 'Altar Service (KNOLTA)',
            'choir' => 'Choir & Liturgical Music',
            'usher' => 'Ushers & Hospitality',
            default => ucfirst(str_replace('_', ' ', $this->role_type)),
        };
    }

    /**
     * @return array<string, list<string>>
     */
    public static function positionCatalog(): array
    {
        return [
            'KNOLTA (Mass Serving)' => [
                'Thurifer (Incense)',
                'Boat Bearer',
                'Cross Bearer (Crucifer)',
                'Candle Bearer 1',
                'Candle Bearer 2',
                'Master of Ceremonies (MC)',
                'Book & Bell Server',
                'Sanctuary Server',
            ],
            'Lectors & Lay Readers' => [
                'First Reading',
                'Second Reading',
                'Responsorial Psalm / Cantor',
                'Prayers of the Faithful',
                'Commentator',
            ],
            'Choir & Liturgical Music' => [
                'Choirmaster / Director',
                'Organist / Keyboardist',
                'Lead Cantor',
                'Choir Member',
            ],
            'Ushers & Church Marshals' => [
                'Main Entrance Host',
                'Offertory Collection',
                'Communion Line Guide',
                'Sanctuary Order',
            ],
            'Media & Communications' => [
                'Livestream Operator',
                'Projection / Slides',
                'Event Photographer',
            ],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function configuredPositionCatalog(?SystemSettingService $settingService = null): array
    {
        $service = $settingService ?? app(SystemSettingService::class);
        $raw = (string) ($service->get('roster.position_catalog') ?? '');
        if ($raw === '') {
            return self::positionCatalog();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || $decoded === []) {
            return self::positionCatalog();
        }

        $clean = [];
        foreach ($decoded as $group => $positions) {
            $gName = trim((string) $group);
            if ($gName === '' || ! is_array($positions)) {
                continue;
            }
            $list = array_values(array_unique(array_filter(array_map(
                static fn ($p) => trim((string) $p),
                $positions
            ))));
            if ($list !== []) {
                $clean[$gName] = $list;
            }
        }

        return $clean !== [] ? $clean : self::positionCatalog();
    }
}
