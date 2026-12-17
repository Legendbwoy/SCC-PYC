<?php

declare(strict_types=1);

namespace Tests\Feature\Events;

use App\Modules\Events\Services\LiturgicalCalendarService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiturgicalCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_liturgical_calendar_service_computes_feasts_seasons_and_readings(): void
    {
        $service = app(LiturgicalCalendarService::class);

        $stAmbrose = $service->forDate(CarbonImmutable::create(2026, 12, 7, 0, 0, 0, 'Africa/Accra'));
        $this->assertSame('Advent', $stAmbrose['season']);
        $this->assertSame('B', $stAmbrose['sundayCycle']);
        $this->assertSame('Saint Ambrose, Bishop and Doctor of the Church', $stAmbrose['title']);
        $this->assertSame('Memorial', $stAmbrose['rank']);
        $this->assertArrayHasKey('gospel', $stAmbrose['readings']);

        $immaculate = $service->forDate(CarbonImmutable::create(2026, 12, 8, 0, 0, 0, 'Africa/Accra'));
        $this->assertSame('The Immaculate Conception of the Blessed Virgin Mary', $immaculate['title']);
        $this->assertSame('Solemnity', $immaculate['rank']);
        $this->assertSame('Lk 1:26–38', $immaculate['readings']['gospel']);

        $christTheKing = $service->forDate(CarbonImmutable::create(2026, 11, 22, 0, 0, 0, 'Africa/Accra'));
        $this->assertSame('Our Lord Jesus Christ, King of the Universe', $christTheKing['title']);
        $this->assertSame('Solemnity', $christTheKing['rank']);

        $stCecilia = $service->forDate(CarbonImmutable::create(2027, 11, 22, 0, 0, 0, 'Africa/Accra'));
        $this->assertSame('Saint Cecilia, Virgin and Martyr (Church Patroness)', $stCecilia['title']);
        $this->assertSame('Patronal Feast', $stCecilia['rank']);
    }

    public function test_landing_page_and_liturgical_calendar_endpoint_return_readings_and_feasts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Church &amp; Liturgical Calendar', false)
            ->assertSee('Readings &amp; Details', false);

        $this->getJson('/api/liturgical-calendar?year=2026&month=12')
            ->assertOk()
            ->assertJsonPath('year', 2026)
            ->assertJsonPath('month', 12)
            ->assertJsonPath('liturgical.2026-12-08.title', 'The Immaculate Conception of the Blessed Virgin Mary')
            ->assertJsonPath('liturgical.2026-12-08.readings.gospel', 'Lk 1:26–38')
            ->assertJsonPath('liturgical.2026-12-08.rosaryMysteryKey', 'sorrowful');

        $this->get('/readings?date=2026-12-08')
            ->assertOk()
            ->assertSee('The Immaculate Conception of the Blessed Virgin Mary')
            ->assertSee('Listen to All Readings')
            ->assertSee('Lk 1:26–38');
    }
}
