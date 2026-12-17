<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Support\Liturgical\CatholicPrayersCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrayersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_has_minimal_three_link_nav(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee(route('gallery'))
            ->assertSee(route('prayers'))
            ->assertSee('Prayers &amp; Rosary', false);
    }

    public function test_prayers_page_renders_english_latin_prayers_and_interactive_rosary(): void
    {
        $this->assertSame('joyful', CatholicPrayersCatalog::mysteryKeyForWeekday(1));
        $this->assertSame('sorrowful', CatholicPrayersCatalog::mysteryKeyForWeekday(2));
        $this->assertSame('glorious', CatholicPrayersCatalog::mysteryKeyForWeekday(3));
        $this->assertSame('luminous', CatholicPrayersCatalog::mysteryKeyForWeekday(4));

        $this->get('/prayers')
            ->assertOk()
            ->assertSee('The Nicene Creed')
            ->assertSee('Symbolum Nicaenum-Constantinopolitanum')
            ->assertSee('Pater Noster')
            ->assertSee('Ave Maria')
            ->assertSee('Prayer to Saint Michael the Archangel')
            ->assertSee('Interactive Rosary')
            ->assertSee('The Joyful Mysteries')
            ->assertSee('The Luminous Mysteries')
            ->assertSee('The Sorrowful Mysteries')
            ->assertSee('The Glorious Mysteries')
            ->assertSee('pycRosarySvg')
            ->assertSee('pycRosaryNodes')
            ->assertSee('pycRosaryPlayBtn')
            ->assertSee('pycVoiceLeader')
            ->assertSee('pycVoiceResponse')
            ->assertSee('pycRosaryResumeBanner')
            ->assertSee('pycBgBells')
            ->assertSee('Start Over');

        $this->getJson('/api/rosary/voices')
            ->assertOk()
            ->assertJsonStructure(['neuralEnabled', 'neuralVoices', 'studioEnabled', 'voices', 'parishVoices', 'parishRecordings']);

        $this->get('/books')
            ->assertOk()
            ->assertSee('Catholic Books &amp; Liturgical Library', false)
            ->assertSee('Roman Missal')
            ->assertSee('Penitential Act (Confiteor)')
            ->assertSee('Consecration &amp; Mystery of Faith', false)
            ->assertSee('GIRM')
            ->assertSee('Liturgical Ordo')
            ->assertSee('Wisdom');
    }
}
