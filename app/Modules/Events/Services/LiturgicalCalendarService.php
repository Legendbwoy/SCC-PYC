<?php

declare(strict_types=1);

namespace App\Modules\Events\Services;

use App\Support\Liturgical\CatholicPrayersCatalog;
use Carbon\CarbonImmutable;

/**
 * Computes Roman Rite Catholic liturgical seasons, colors, feast days,
 * solemnities, memorials, and Mass reading citations for any date or month.
 */
class LiturgicalCalendarService
{
    private const WEEKDAY_NAMES = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    /**
     * Fixed General Roman Calendar & Parish Patronal celebrations (MM-DD).
     *
     * @var array<string, array{title: string, rank: string, color: string, readings?: array<string, string>, note?: string}>
     */
    private const FIXED_CELEBRATIONS = [
        '01-01' => [
            'title' => 'Solemnity of Mary, the Holy Mother of God',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Nm 6:22–27', 'psalm' => 'Ps 67:2–3, 5, 6, 8', 'second' => 'Gal 4:4–7', 'gospel' => 'Lk 2:16–21'],
            'note' => 'Octave Day of the Nativity of the Lord & World Day of Peace.',
        ],
        '01-06' => [
            'title' => 'The Epiphany of the Lord',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Is 60:1–6', 'psalm' => 'Ps 72:1–2, 7–8, 10–13', 'second' => 'Eph 3:2–3a, 5–6', 'gospel' => 'Mt 2:1–12'],
        ],
        '01-25' => [
            'title' => 'Conversion of Saint Paul the Apostle',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Acts 22:3–16', 'psalm' => 'Ps 117:1bc, 2', 'gospel' => 'Mk 16:15–18'],
        ],
        '02-02' => [
            'title' => 'The Presentation of the Lord',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Mal 3:1–4', 'psalm' => 'Ps 24:7–10', 'second' => 'Heb 2:14–18', 'gospel' => 'Lk 2:22–40'],
            'note' => 'Candlemas — Blessing of Candles.',
        ],
        '02-22' => [
            'title' => 'The Chair of Saint Peter the Apostle',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => '1 Pt 5:1–4', 'psalm' => 'Ps 23:1–6', 'gospel' => 'Mt 16:13–19'],
        ],
        '03-19' => [
            'title' => 'Saint Joseph, Spouse of the Blessed Virgin Mary',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => '2 Sm 7:4–5a, 12–14a, 16', 'psalm' => 'Ps 89:2–5, 27, 29', 'second' => 'Rom 4:13, 16–18, 22', 'gospel' => 'Mt 1:16, 18–21, 24a'],
        ],
        '03-25' => [
            'title' => 'The Annunciation of the Lord',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Is 7:10–14; 8:10', 'psalm' => 'Ps 40:7–11', 'second' => 'Heb 10:4–10', 'gospel' => 'Lk 1:26–38'],
        ],
        '04-25' => [
            'title' => 'Saint Mark, Evangelist',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => '1 Pt 5:5b–14', 'psalm' => 'Ps 89:2–3, 6–7, 16–17', 'gospel' => 'Mk 16:15–20'],
        ],
        '05-01' => [
            'title' => 'Saint Joseph the Worker',
            'rank' => 'Memorial',
            'color' => 'white',
            'readings' => ['first' => 'Gn 1:26–2:3', 'psalm' => 'Ps 90:2–4, 12–14, 16', 'gospel' => 'Mt 13:54–58'],
        ],
        '05-03' => [
            'title' => 'Saints Philip and James, Apostles',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => '1 Cor 15:1–8', 'psalm' => 'Ps 19:2–5', 'gospel' => 'Jn 14:6–14'],
        ],
        '05-14' => [
            'title' => 'Saint Matthias, Apostle',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Acts 1:15–17, 20–26', 'psalm' => 'Ps 113:1–8', 'gospel' => 'Jn 15:9–17'],
        ],
        '05-31' => [
            'title' => 'The Visitation of the Blessed Virgin Mary',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Zep 3:14–18a', 'psalm' => 'Is 12:2–6', 'gospel' => 'Lk 1:39–56'],
        ],
        '06-24' => [
            'title' => 'The Nativity of Saint John the Baptist',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Is 49:1–6', 'psalm' => 'Ps 139:1b–3, 13–15', 'second' => 'Acts 13:22–26', 'gospel' => 'Lk 1:57–66, 80'],
        ],
        '06-29' => [
            'title' => 'Saints Peter and Paul, Apostles',
            'rank' => 'Solemnity',
            'color' => 'red',
            'readings' => ['first' => 'Acts 12:1–11', 'psalm' => 'Ps 34:2–9', 'second' => '2 Tm 4:6–8, 17–18', 'gospel' => 'Mt 16:13–19'],
        ],
        '07-03' => [
            'title' => 'Saint Thomas, Apostle',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Eph 2:19–22', 'psalm' => 'Ps 117:1bc, 2', 'gospel' => 'Jn 20:24–29'],
        ],
        '07-22' => [
            'title' => 'Saint Mary Magdalene',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Sg 3:1–4b', 'psalm' => 'Ps 63:2–6, 8–9', 'gospel' => 'Jn 20:1–2, 11–18'],
        ],
        '07-25' => [
            'title' => 'Saint James, Apostle',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => '2 Cor 4:7–15', 'psalm' => 'Ps 126:1bc–6', 'gospel' => 'Mt 20:20–28'],
        ],
        '08-06' => [
            'title' => 'The Transfiguration of the Lord',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Dn 7:9–10, 13–14', 'psalm' => 'Ps 97:1–2, 5–6, 9', 'second' => '2 Pt 1:16–19', 'gospel' => 'Mt 17:1–9'],
        ],
        '08-10' => [
            'title' => 'Saint Lawrence, Deacon and Martyr',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => '2 Cor 9:6–10', 'psalm' => 'Ps 112:1–2, 5–9', 'gospel' => 'Jn 12:24–26'],
        ],
        '08-15' => [
            'title' => 'The Assumption of the Blessed Virgin Mary',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Rv 11:19a; 12:1–6a, 10ab', 'psalm' => 'Ps 45:10–12, 16', 'second' => '1 Cor 15:20–27', 'gospel' => 'Lk 1:39–56'],
        ],
        '08-22' => [
            'title' => 'The Queenship of the Blessed Virgin Mary',
            'rank' => 'Memorial',
            'color' => 'white',
        ],
        '08-24' => [
            'title' => 'Saint Bartholomew, Apostle',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Rv 21:9b–14', 'psalm' => 'Ps 145:10–13, 17–18', 'gospel' => 'Jn 1:45–51'],
        ],
        '09-08' => [
            'title' => 'The Nativity of the Blessed Virgin Mary',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Mi 5:1–4a', 'psalm' => 'Ps 13:6ab, 6c', 'gospel' => 'Mt 1:1–16, 18–23'],
        ],
        '09-14' => [
            'title' => 'The Exaltation of the Holy Cross',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Nm 21:4b–9', 'psalm' => 'Ps 78:1bc–2, 34–38', 'second' => 'Phil 2:6–11', 'gospel' => 'Jn 3:13–17'],
        ],
        '09-21' => [
            'title' => 'Saint Matthew, Apostle and Evangelist',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Eph 4:1–7, 11–13', 'psalm' => 'Ps 19:2–5', 'gospel' => 'Mt 9:9–13'],
        ],
        '09-29' => [
            'title' => 'Saints Michael, Gabriel, and Raphael, Archangels',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Dn 7:9–10, 13–14', 'psalm' => 'Ps 138:1–5', 'gospel' => 'Jn 1:47–51'],
        ],
        '10-04' => [
            'title' => 'Saint Francis of Assisi',
            'rank' => 'Memorial',
            'color' => 'white',
        ],
        '10-18' => [
            'title' => 'Saint Luke, Evangelist',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => '2 Tm 4:10–17b', 'psalm' => 'Ps 145:10–13, 17–18', 'gospel' => 'Lk 10:1–9'],
        ],
        '10-28' => [
            'title' => 'Saints Simon and Jude, Apostles',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Eph 2:19–22', 'psalm' => 'Ps 19:2–5', 'gospel' => 'Lk 6:12–16'],
        ],
        '11-01' => [
            'title' => 'All Saints',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Rv 7:2–4, 9–14', 'psalm' => 'Ps 24:1bc–4ab, 5–6', 'second' => '1 Jn 3:1–3', 'gospel' => 'Mt 5:1–12a'],
        ],
        '11-02' => [
            'title' => 'The Commemoration of All the Faithful Departed (All Souls)',
            'rank' => 'Commemoration',
            'color' => 'violet',
            'readings' => ['first' => 'Wis 3:1–9', 'psalm' => 'Ps 23:1–6', 'second' => 'Rom 5:5–11', 'gospel' => 'Jn 6:37–40'],
        ],
        '11-09' => [
            'title' => 'The Dedication of the Lateran Basilica',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Ez 47:1–2, 8–9, 12', 'psalm' => 'Ps 46:2–3, 5–6, 8–9', 'second' => '1 Cor 3:9c–11, 16–17', 'gospel' => 'Jn 2:13–22'],
        ],
        '11-22' => [
            'title' => 'Saint Cecilia, Virgin and Martyr (Parish Patroness)',
            'rank' => 'Patronal Feast',
            'color' => 'red',
            'readings' => ['first' => 'Hos 2:16bc, 17cd, 21–22', 'psalm' => 'Ps 45:11–12, 14–17', 'gospel' => 'Mt 25:1–13'],
            'note' => 'Patroness of St. Cecilia Catholic Church, Fafraha, and of Sacred Music.',
        ],
        '11-30' => [
            'title' => 'Saint Andrew, Apostle',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Rom 10:9–18', 'psalm' => 'Ps 19:8–11', 'gospel' => 'Mt 4:18–22'],
        ],
        '12-03' => [
            'title' => 'Saint Francis Xavier, Priest',
            'rank' => 'Memorial',
            'color' => 'white',
        ],
        '12-06' => [
            'title' => 'Saint Nicholas, Bishop',
            'rank' => 'Optional Memorial',
            'color' => 'white',
        ],
        '12-07' => [
            'title' => 'Saint Ambrose, Bishop and Doctor of the Church',
            'rank' => 'Memorial',
            'color' => 'white',
            'note' => '4th-century Bishop of Milan, mentor to St. Augustine, and Doctor of the Church.',
        ],
        '12-08' => [
            'title' => 'The Immaculate Conception of the Blessed Virgin Mary',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Gn 3:9–15, 20', 'psalm' => 'Ps 98:1–4', 'second' => 'Eph 1:3–6, 11–12', 'gospel' => 'Lk 1:26–38'],
        ],
        '12-12' => [
            'title' => 'Our Lady of Guadalupe',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => 'Zec 2:14–17', 'psalm' => 'Jdt 13:18bcde, 19', 'gospel' => 'Lk 1:26–38'],
        ],
        '12-13' => [
            'title' => 'Saint Lucy, Virgin and Martyr',
            'rank' => 'Memorial',
            'color' => 'red',
        ],
        '12-14' => [
            'title' => 'Saint John of the Cross, Priest and Doctor',
            'rank' => 'Memorial',
            'color' => 'white',
        ],
        '12-25' => [
            'title' => 'The Nativity of the Lord (Christmas)',
            'rank' => 'Solemnity',
            'color' => 'white',
            'readings' => ['first' => 'Is 52:7–10', 'psalm' => 'Ps 98:1–6', 'second' => 'Heb 1:1–6', 'gospel' => 'Jn 1:1–18'],
        ],
        '12-26' => [
            'title' => 'Saint Stephen, The First Martyr',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => 'Acts 6:8–10; 7:54–59', 'psalm' => 'Ps 31:3cd–4, 6, 8ab, 16bc, 17', 'gospel' => 'Mt 10:17–22'],
        ],
        '12-27' => [
            'title' => 'Saint John, Apostle and Evangelist',
            'rank' => 'Feast',
            'color' => 'white',
            'readings' => ['first' => '1 Jn 1:1–4', 'psalm' => 'Ps 97:1–2, 5–6, 11–12', 'gospel' => 'Jn 20:1a, 2–8'],
        ],
        '12-28' => [
            'title' => 'The Holy Innocents, Martyrs',
            'rank' => 'Feast',
            'color' => 'red',
            'readings' => ['first' => '1 Jn 1:5–2:2', 'psalm' => 'Ps 124:2–5, 7b–8', 'gospel' => 'Mt 2:13–18'],
        ],
    ];

    /**
     * Build liturgical day entries keyed by Y-m-d for an entire month.
     *
     * @return array<string, array<string, mixed>>
     */
    public function forMonth(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Africa/Accra');
        $daysInMonth = $start->daysInMonth;
        $days = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = $start->day($day);
            $days[$date->format('Y-m-d')] = $this->forDate($date);
        }

        return $days;
    }

    /**
     * Build liturgical day entries keyed by Y-m-d across a range of months.
     *
     * @return array<string, array<string, mixed>>
     */
    public function forMonthRange(CarbonImmutable $fromMonth, int $monthsCount): array
    {
        $result = [];
        for ($i = 0; $i < $monthsCount; $i++) {
            $target = $fromMonth->addMonths($i);
            $result += $this->forMonth($target->year, $target->month);
        }

        return $result;
    }

    /**
     * Compute the full liturgical metadata and Mass readings for a single date.
     *
     * @return array<string, mixed>
     */
    public function forDate(CarbonImmutable $date): array
    {
        $year = $date->year;
        $firstAdventThisYear = $this->firstSundayOfAdvent($year);
        $liturgicalYear = $date->greaterThanOrEqualTo($firstAdventThisYear) ? $year + 1 : $year;

        $sundayCycle = match ($liturgicalYear % 3) {
            1 => 'A',
            2 => 'B',
            default => 'C',
        };
        $weekdayCycle = ($liturgicalYear % 2 === 1) ? 'I' : 'II';

        $easter = $this->easterSunday($year);
        $ashWednesday = $easter->subDays(46);
        $palmSunday = $easter->subDays(7);
        $holyThursday = $easter->subDays(3);
        $goodFriday = $easter->subDays(2);
        $holySaturday = $easter->subDay();
        $ascension = $easter->addDays(39);
        $pentecost = $easter->addDays(49);
        $trinitySunday = $easter->addDays(56);
        $corpusChristi = $easter->addDays(63);
        $sacredHeart = $easter->addDays(68);

        $adventStart = $date->greaterThanOrEqualTo($firstAdventThisYear)
            ? $firstAdventThisYear
            : $this->firstSundayOfAdvent($year - 1);

        $christmas = CarbonImmutable::create($adventStart->year, 12, 25, 0, 0, 0, 'Africa/Accra');
        $epiphany = CarbonImmutable::create($adventStart->year + 1, 1, 6, 0, 0, 0, 'Africa/Accra');
        $baptismOfLord = $this->baptismOfTheLord($epiphany);
        $christTheKing = $this->firstSundayOfAdvent($year)->subDays(7);

        // Determine base season & Sunday/weekday title
        [$season, $seasonColor, $baseTitle, $baseRank, $weekNumber] = $this->resolveSeasonDay(
            $date,
            $adventStart,
            $christmas,
            $baptismOfLord,
            $ashWednesday,
            $easter,
            $pentecost,
            $christTheKing
        );

        $title = $baseTitle;
        $rank = $baseRank;
        $color = $seasonColor;
        $note = null;
        $readings = $this->resolveReadings($date, $season, $weekNumber, $sundayCycle, $weekdayCycle, $easter);

        // Check movable solemnities & feasts (override Sundays/weekdays as appropriate)
        $movable = $this->resolveMovableCelebration(
            $date,
            $ashWednesday,
            $palmSunday,
            $holyThursday,
            $goodFriday,
            $holySaturday,
            $easter,
            $ascension,
            $pentecost,
            $trinitySunday,
            $corpusChristi,
            $sacredHeart,
            $christTheKing,
            $baptismOfLord,
            $christmas,
            $sundayCycle
        );

        if ($movable !== null) {
            $title = $movable['title'];
            $rank = $movable['rank'];
            $color = $movable['color'];
            $readings = $movable['readings'] ?? $readings;
            $note = $movable['note'] ?? null;
        } else {
            // Check fixed Roman / Patronal celebrations
            $mmdd = $date->format('m-d');
            if (isset(self::FIXED_CELEBRATIONS[$mmdd])) {
                $fixed = self::FIXED_CELEBRATIONS[$mmdd];
                $isSunday = $date->dayOfWeek === 0;

                // Solemnities & Feasts of the Lord take precedence on Sundays outside Advent/Lent/Easter;
                // Memorials yield to Sundays of any season.
                $takesPrecedence = ! $isSunday
                    || ($fixed['rank'] === 'Solemnity' && ! in_array($season, ['Advent', 'Lent', 'Sacred Triduum', 'Easter'], true))
                    || $mmdd === '11-22';

                if ($takesPrecedence) {
                    $title = $fixed['title'];
                    $rank = $fixed['rank'];
                    $color = $fixed['color'];
                    if (! empty($fixed['readings'])) {
                        $readings = $fixed['readings'];
                    }
                    $note = $fixed['note'] ?? null;
                } else {
                    $note = 'Commemorated / Observed: '.$fixed['title'];
                }
            }
        }

        // Gaudete & Laetare Sundays (Rose)
        if ($season === 'Advent' && $weekNumber === 3 && $date->dayOfWeek === 0) {
            $color = 'rose';
            $note = $note ?? 'Gaudete Sunday ("Rejoice") — Third Sunday of Advent.';
        } elseif ($season === 'Lent' && $weekNumber === 4 && $date->dayOfWeek === 0) {
            $color = 'rose';
            $note = $note ?? 'Laetare Sunday ("Rejoice") — Fourth Sunday of Lent.';
        }

        $rosaryKey = CatholicPrayersCatalog::mysteryKeyForWeekday($date->dayOfWeek);
        $rosaryTitle = match ($rosaryKey) {
            'joyful' => 'The Joyful Mysteries (Mon & Sat)',
            'luminous' => 'The Luminous Mysteries (Thu)',
            'sorrowful' => 'The Sorrowful Mysteries (Tue & Fri)',
            default => 'The Glorious Mysteries (Wed & Sun)',
        };

        return [
            'date' => $date->format('Y-m-d'),
            'season' => $season,
            'sundayCycle' => $sundayCycle,
            'weekdayCycle' => $weekdayCycle,
            'title' => $title,
            'rank' => $rank,
            'color' => $color,
            'colorLabel' => $this->colorLabel($color),
            'readings' => $readings,
            'note' => $note,
            'isCelebration' => in_array($rank, ['Solemnity', 'Feast', 'Patronal Feast', 'Memorial', 'Sunday'], true),
            'rosaryMysteryKey' => $rosaryKey,
            'rosaryMysteryTitle' => $rosaryTitle,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string, 4: int}
     */
    private function resolveSeasonDay(
        CarbonImmutable $date,
        CarbonImmutable $adventStart,
        CarbonImmutable $christmas,
        CarbonImmutable $baptismOfLord,
        CarbonImmutable $ashWednesday,
        CarbonImmutable $easter,
        CarbonImmutable $pentecost,
        CarbonImmutable $christTheKing
    ): array {
        $weekdayName = self::WEEKDAY_NAMES[$date->dayOfWeek];
        $isSunday = $date->dayOfWeek === 0;

        // Advent
        if ($date->greaterThanOrEqualTo($adventStart) && $date->lessThan($christmas)) {
            $week = (int) floor($adventStart->diffInDays($date) / 7) + 1;
            $title = $isSunday
                ? $this->ordinal($week).' Sunday of Advent'
                : "{$weekdayName} of the ".$this->ordinal($week).' Week of Advent';

            return ['Advent', 'violet', $title, $isSunday ? 'Sunday' : 'Feria', $week];
        }

        // Christmas Time (Dec 25 through Baptism of the Lord)
        if ($date->greaterThanOrEqualTo($christmas) || $date->lessThanOrEqualTo($baptismOfLord)) {
            $daysFromChristmas = $date->greaterThanOrEqualTo($christmas)
                ? (int) $christmas->diffInDays($date)
                : (int) CarbonImmutable::create($date->year - 1, 12, 25, 0, 0, 0, 'Africa/Accra')->diffInDays($date);
            $week = (int) floor($daysFromChristmas / 7) + 1;

            if ($isSunday && $date->format('m-d') !== '12-25' && $date->format('m-d') !== '01-01') {
                $title = $date->month === 12
                    ? 'Feast of the Holy Family of Jesus, Mary, and Joseph'
                    : '2nd Sunday after the Nativity';

                return ['Christmas', 'white', $title, $date->month === 12 ? 'Feast' : 'Sunday', $week];
            }

            return ['Christmas', 'white', "{$weekdayName} of Christmas Time", 'Feria', $week];
        }

        // Lent
        if ($date->greaterThanOrEqualTo($ashWednesday) && $date->lessThan($easter->subDays(3))) {
            if ($date->lessThan($ashWednesday->addDays(4))) {
                return ['Lent', 'violet', "{$weekdayName} after Ash Wednesday", 'Feria', 0];
            }

            $firstSundayLent = $ashWednesday->addDays(4);
            $week = (int) floor($firstSundayLent->diffInDays($date) / 7) + 1;
            $title = $isSunday
                ? $this->ordinal($week).' Sunday of Lent'
                : "{$weekdayName} of the ".$this->ordinal($week).' Week of Lent';

            return ['Lent', 'violet', $title, $isSunday ? 'Sunday' : 'Feria', $week];
        }

        // Sacred Paschal Triduum
        if ($date->greaterThanOrEqualTo($easter->subDays(3)) && $date->lessThan($easter)) {
            return ['Sacred Triduum', 'white', "{$weekdayName} of Holy Week", 'Triduum', 0];
        }

        // Easter Time
        if ($date->greaterThanOrEqualTo($easter) && $date->lessThanOrEqualTo($pentecost)) {
            $week = (int) floor($easter->diffInDays($date) / 7) + 1;
            $title = $isSunday
                ? $this->ordinal($week).' Sunday of Easter'
                : "{$weekdayName} of the ".$this->ordinal($week).' Week of Easter';

            return ['Easter', 'white', $title, $isSunday ? 'Sunday' : 'Feria', $week];
        }

        // Ordinary Time
        if ($date->lessThan($ashWednesday)) {
            $week = (int) floor($baptismOfLord->addDay()->diffInDays($date) / 7) + 1;
        } else {
            $weeksRemaining = (int) ceil($date->diffInDays($christTheKing) / 7);
            $week = max(1, 34 - $weeksRemaining);
        }

        $title = $isSunday
            ? $this->ordinal($week).' Sunday in Ordinary Time'
            : "{$weekdayName} of the ".$this->ordinal($week).' Week in Ordinary Time';

        return ['Ordinary Time', 'green', $title, $isSunday ? 'Sunday' : 'Feria', $week];
    }

    /**
     * @return array{title: string, rank: string, color: string, readings?: array<string, string>, note?: string}|null
     */
    private function resolveMovableCelebration(
        CarbonImmutable $date,
        CarbonImmutable $ashWednesday,
        CarbonImmutable $palmSunday,
        CarbonImmutable $holyThursday,
        CarbonImmutable $goodFriday,
        CarbonImmutable $holySaturday,
        CarbonImmutable $easter,
        CarbonImmutable $ascension,
        CarbonImmutable $pentecost,
        CarbonImmutable $trinitySunday,
        CarbonImmutable $corpusChristi,
        CarbonImmutable $sacredHeart,
        CarbonImmutable $christTheKing,
        CarbonImmutable $baptismOfLord,
        CarbonImmutable $christmas,
        string $sundayCycle
    ): ?array {
        $d = $date->format('Y-m-d');

        if ($d === $baptismOfLord->format('Y-m-d')) {
            return [
                'title' => 'The Baptism of the Lord',
                'rank' => 'Feast',
                'color' => 'white',
                'readings' => ['first' => 'Is 42:1–4, 6–7', 'psalm' => 'Ps 29:1–4, 9–10', 'second' => 'Acts 10:34–38', 'gospel' => match ($sundayCycle) {
                    'A' => 'Mt 3:13–17',
                    'B' => 'Mk 1:7–11',
                    default => 'Lk 3:15–16, 21–22',
                }],
            ];
        }

        if ($d === $ashWednesday->format('Y-m-d')) {
            return [
                'title' => 'Ash Wednesday',
                'rank' => 'Fast & Abstinence',
                'color' => 'violet',
                'readings' => ['first' => 'Jl 2:12–18', 'psalm' => 'Ps 51:3–6, 12–14, 17', 'second' => '2 Cor 5:20–6:2', 'gospel' => 'Mt 6:1–6, 16–18'],
                'note' => 'Beginning of Lent — Imposition of Ashes.',
            ];
        }

        if ($d === $palmSunday->format('Y-m-d')) {
            return [
                'title' => 'Palm Sunday of the Passion of the Lord',
                'rank' => 'Sunday',
                'color' => 'red',
                'readings' => ['first' => 'Is 50:4–7', 'psalm' => 'Ps 22:8–9, 17–20, 23–24', 'second' => 'Phil 2:6–11', 'gospel' => match ($sundayCycle) {
                    'A' => 'Mt 26:14–27:66',
                    'B' => 'Mk 14:1–15:47',
                    default => 'Lk 22:14–23:56',
                }],
            ];
        }

        if ($d === $holyThursday->format('Y-m-d')) {
            return [
                'title' => 'Thursday of the Lord\'s Supper (Holy Thursday)',
                'rank' => 'Triduum',
                'color' => 'white',
                'readings' => ['first' => 'Ex 12:1–8, 11–14', 'psalm' => 'Ps 116:12–13, 15–18', 'second' => '1 Cor 11:23–26', 'gospel' => 'Jn 13:1–15'],
            ];
        }

        if ($d === $goodFriday->format('Y-m-d')) {
            return [
                'title' => 'Friday of the Passion of the Lord (Good Friday)',
                'rank' => 'Triduum',
                'color' => 'red',
                'readings' => ['first' => 'Is 52:13–53:12', 'psalm' => 'Ps 31:2, 6, 12–13, 15–17, 25', 'second' => 'Heb 4:14–16; 5:7–9', 'gospel' => 'Jn 18:1–19:42'],
                'note' => 'Day of Fasting & Abstinence.',
            ];
        }

        if ($d === $holySaturday->format('Y-m-d')) {
            return [
                'title' => 'Holy Saturday — The Easter Vigil in the Holy Night',
                'rank' => 'Triduum',
                'color' => 'white',
                'readings' => ['first' => 'Gn 1:1–2:2', 'psalm' => 'Ps 104:1–2, 5–6, 10, 12–14, 24, 35', 'second' => 'Rom 6:3–11', 'gospel' => match ($sundayCycle) {
                    'A' => 'Mt 28:1–10',
                    'B' => 'Mk 16:1–7',
                    default => 'Lk 24:1–12',
                }],
            ];
        }

        if ($d === $easter->format('Y-m-d')) {
            return [
                'title' => 'Easter Sunday of the Resurrection of the Lord',
                'rank' => 'Solemnity',
                'color' => 'white',
                'readings' => ['first' => 'Acts 10:34a, 37–43', 'psalm' => 'Ps 118:1–2, 16–17, 22–23', 'second' => 'Col 3:1–4', 'gospel' => 'Jn 20:1–9'],
            ];
        }

        if ($d === $easter->addDays(7)->format('Y-m-d')) {
            return [
                'title' => '2nd Sunday of Easter (Divine Mercy Sunday)',
                'rank' => 'Solemnity',
                'color' => 'white',
                'readings' => ['first' => 'Acts 2:42–47', 'psalm' => 'Ps 118:2–4, 13–15, 22–24', 'second' => '1 Pt 1:3–9', 'gospel' => 'Jn 20:19–31'],
            ];
        }

        if ($d === $ascension->format('Y-m-d')) {
            return [
                'title' => 'The Ascension of the Lord',
                'rank' => 'Solemnity',
                'color' => 'white',
                'readings' => ['first' => 'Acts 1:1–11', 'psalm' => 'Ps 47:2–3, 6–9', 'second' => 'Eph 1:17–23', 'gospel' => match ($sundayCycle) {
                    'A' => 'Mt 28:16–20',
                    'B' => 'Mk 16:15–20',
                    default => 'Lk 24:46–53',
                }],
            ];
        }

        if ($d === $pentecost->format('Y-m-d')) {
            return [
                'title' => 'Pentecost Sunday',
                'rank' => 'Solemnity',
                'color' => 'red',
                'readings' => ['first' => 'Acts 2:1–11', 'psalm' => 'Ps 104:1, 24, 29–31, 34', 'second' => '1 Cor 12:3b–7, 12–13', 'gospel' => 'Jn 20:19–23'],
            ];
        }

        if ($d === $trinitySunday->format('Y-m-d')) {
            return [
                'title' => 'The Most Holy Trinity',
                'rank' => 'Solemnity',
                'color' => 'white',
                'readings' => match ($sundayCycle) {
                    'A' => ['first' => 'Ex 34:4b–6, 8–9', 'psalm' => 'Dn 3:52–56', 'second' => '2 Cor 13:11–13', 'gospel' => 'Jn 3:16–18'],
                    'B' => ['first' => 'Dt 4:32–34, 39–40', 'psalm' => 'Ps 33:4–6, 9, 18–20, 22', 'second' => 'Rom 8:14–17', 'gospel' => 'Mt 28:16–20'],
                    default => ['first' => 'Prv 8:22–31', 'psalm' => 'Ps 8:4–9', 'second' => 'Rom 5:1–5', 'gospel' => 'Jn 16:12–15'],
                },
            ];
        }

        if ($d === $corpusChristi->format('Y-m-d')) {
            return [
                'title' => 'The Most Holy Body and Blood of Christ (Corpus Christi)',
                'rank' => 'Solemnity',
                'color' => 'white',
                'readings' => match ($sundayCycle) {
                    'A' => ['first' => 'Dt 8:2–3, 14b–16a', 'psalm' => 'Ps 147:12–15, 19–20', 'second' => '1 Cor 10:16–17', 'gospel' => 'Jn 6:51–58'],
                    'B' => ['first' => 'Ex 24:3–8', 'psalm' => 'Ps 116:12–13, 15–18', 'second' => 'Heb 9:11–15', 'gospel' => 'Mk 14:12–16, 22–26'],
                    default => ['first' => 'Gn 14:18–20', 'psalm' => 'Ps 110:1–4', 'second' => '1 Cor 11:23–26', 'gospel' => 'Lk 9:11b–17'],
                },
            ];
        }

        if ($d === $sacredHeart->format('Y-m-d')) {
            return [
                'title' => 'The Most Sacred Heart of Jesus',
                'rank' => 'Solemnity',
                'color' => 'white',
                'readings' => ['first' => 'Dt 7:6–11', 'psalm' => 'Ps 103:1–4, 6–8, 10', 'second' => '1 Jn 4:7–16', 'gospel' => 'Mt 11:25–30'],
            ];
        }

        if ($d === $christTheKing->format('Y-m-d')) {
            return [
                'title' => 'Our Lord Jesus Christ, King of the Universe',
                'rank' => 'Solemnity',
                'color' => 'white',
                'note' => $date->format('m-d') === '11-22'
                    ? 'Parish Patronal Feast (Saint Cecilia, Virgin and Martyr) is commemorated.'
                    : null,
                'readings' => match ($sundayCycle) {
                    'A' => ['first' => 'Ez 34:11–12, 15–17', 'psalm' => 'Ps 23:1–3, 5–6', 'second' => '1 Cor 15:20–26, 28', 'gospel' => 'Mt 25:31–46'],
                    'B' => ['first' => 'Dn 7:13–14', 'psalm' => 'Ps 93:1–2, 5', 'second' => 'Rv 1:5–8', 'gospel' => 'Jn 18:33b–37'],
                    default => ['first' => '2 Sm 5:1–3', 'psalm' => 'Ps 122:1–5', 'second' => 'Col 1:12–20', 'gospel' => 'Lk 23:35–43'],
                },
            ];
        }

        // Holy Family (Sunday within Christmas Octave, or Dec 30 if no Sunday)
        if ($date->month === 12 && $date->day >= 26 && $date->day <= 31 && $date->dayOfWeek === 0) {
            return [
                'title' => 'The Holy Family of Jesus, Mary, and Joseph',
                'rank' => 'Feast',
                'color' => 'white',
                'readings' => ['first' => 'Sir 3:2–6, 12–14', 'psalm' => 'Ps 128:1–5', 'second' => 'Col 3:12–21', 'gospel' => match ($sundayCycle) {
                    'A' => 'Mt 2:13–15, 19–23',
                    'B' => 'Lk 2:22–40',
                    default => 'Lk 2:41–52',
                }],
            ];
        }

        return null;
    }

    /**
     * Resolve lectionary reading citations for Sundays and Weekdays.
     *
     * @return array<string, string>
     */
    private function resolveReadings(
        CarbonImmutable $date,
        string $season,
        int $week,
        string $sundayCycle,
        string $weekdayCycle,
        CarbonImmutable $easter
    ): array {
        $isSunday = $date->dayOfWeek === 0;

        if ($season === 'Advent') {
            if ($isSunday) {
                $adventSundays = [
                    'A' => [
                        1 => ['first' => 'Is 2:1–5', 'psalm' => 'Ps 122:1–9', 'second' => 'Rom 13:11–14', 'gospel' => 'Mt 24:37–44'],
                        2 => ['first' => 'Is 11:1–10', 'psalm' => 'Ps 72:1–2, 7–8, 12–13, 17', 'second' => 'Rom 15:4–9', 'gospel' => 'Mt 3:1–12'],
                        3 => ['first' => 'Is 35:1–6a, 10', 'psalm' => 'Ps 146:6–10', 'second' => 'Jas 5:7–10', 'gospel' => 'Mt 11:2–11'],
                        4 => ['first' => 'Is 7:10–14', 'psalm' => 'Ps 24:1–6', 'second' => 'Rom 1:1–7', 'gospel' => 'Mt 1:18–24'],
                    ],
                    'B' => [
                        1 => ['first' => 'Is 63:16b–17, 19b; 64:2–7', 'psalm' => 'Ps 80:2–3, 15–16, 18–19', 'second' => '1 Cor 1:3–9', 'gospel' => 'Mk 13:33–37'],
                        2 => ['first' => 'Is 40:1–5, 9–11', 'psalm' => 'Ps 85:9–14', 'second' => '2 Pt 3:8–14', 'gospel' => 'Mk 1:1–8'],
                        3 => ['first' => 'Is 61:1–2a, 10–11', 'psalm' => 'Lk 1:46–50, 53–54', 'second' => '1 Thes 5:16–24', 'gospel' => 'Jn 1:6–8, 19–28'],
                        4 => ['first' => '2 Sm 7:1–5, 8b–12, 14a, 16', 'psalm' => 'Ps 89:2–5, 27, 29', 'second' => 'Rom 16:25–27', 'gospel' => 'Lk 1:26–38'],
                    ],
                    'C' => [
                        1 => ['first' => 'Jer 33:14–16', 'psalm' => 'Ps 25:4–5, 8–10, 14', 'second' => '1 Thes 3:12–4:2', 'gospel' => 'Lk 21:25–28, 34–36'],
                        2 => ['first' => 'Bar 5:1–9', 'psalm' => 'Ps 126:1–6', 'second' => 'Phil 1:4–6, 8–11', 'gospel' => 'Lk 3:1–6'],
                        3 => ['first' => 'Zep 3:14–18a', 'psalm' => 'Is 12:2–6', 'second' => 'Phil 4:4–7', 'gospel' => 'Lk 3:10–18'],
                        4 => ['first' => 'Mi 5:1–4a', 'psalm' => 'Ps 80:2–3, 15–16, 18–19', 'second' => 'Heb 10:5–10', 'gospel' => 'Lk 1:39–45'],
                    ],
                ];

                return $adventSundays[$sundayCycle][$week] ?? $adventSundays['A'][1];
            }

            // Advent weekdays
            $adventWeekdays = [
                1 => ['first' => 'Is 2:1–5', 'psalm' => 'Ps 122:1–9', 'gospel' => 'Mt 8:5–11'],
                2 => ['first' => 'Is 35:1–10', 'psalm' => 'Ps 85:9–14', 'gospel' => 'Lk 5:17–26'],
                3 => ['first' => 'Nm 24:2–7, 15–17a', 'psalm' => 'Ps 25:4–9', 'gospel' => 'Mt 21:23–27'],
                4 => ['first' => 'Mal 3:1–4, 23–24', 'psalm' => 'Ps 25:4–5, 8–10, 14', 'gospel' => 'Lk 1:57–66'],
            ];

            if ($date->month === 12 && $date->day === 7) {
                return ['first' => 'Is 35:1–10', 'psalm' => 'Ps 85:9ab, 10–14', 'gospel' => 'Lk 5:17–26'];
            }

            return $adventWeekdays[$week] ?? ['first' => 'Is 40:1–11', 'psalm' => 'Ps 96:1–3, 10–13', 'gospel' => 'Mt 18:12–14'];
        }

        if ($season === 'Lent') {
            if ($isSunday) {
                $lentSundays = [
                    1 => ['first' => 'Dt 26:4–10', 'psalm' => 'Ps 91:1–2, 10–15', 'second' => 'Rom 10:8–13', 'gospel' => $sundayCycle === 'A' ? 'Mt 4:1–11' : ($sundayCycle === 'B' ? 'Mk 1:12–15' : 'Lk 4:1–13')],
                    2 => ['first' => 'Gn 12:1–4a', 'psalm' => 'Ps 33:4–5, 18–20, 22', 'second' => '2 Tm 1:8b–10', 'gospel' => $sundayCycle === 'A' ? 'Mt 17:1–9' : ($sundayCycle === 'B' ? 'Mk 9:2–10' : 'Lk 9:28b–36')],
                    3 => ['first' => 'Ex 17:3–7', 'psalm' => 'Ps 95:1–2, 6–9', 'second' => 'Rom 5:1–2, 5–8', 'gospel' => 'Jn 4:5–42'],
                    4 => ['first' => '1 Sm 16:1b, 6–7, 10–13a', 'psalm' => 'Ps 23:1–6', 'second' => 'Eph 5:8–14', 'gospel' => 'Jn 9:1–41'],
                    5 => ['first' => 'Ez 37:12–14', 'psalm' => 'Ps 130:1–8', 'second' => 'Rom 8:8–11', 'gospel' => 'Jn 11:1–45'],
                ];

                return $lentSundays[$week] ?? ['first' => 'Is 43:16–21', 'psalm' => 'Ps 126:1–6', 'second' => 'Phil 3:8–14', 'gospel' => 'Jn 8:1–11'];
            }

            return ['first' => 'Is 55:10–11', 'psalm' => 'Ps 34:4–7, 16–19', 'gospel' => 'Mt 6:7–15'];
        }

        if ($season === 'Easter') {
            if ($isSunday) {
                $easterSundays = [
                    3 => ['first' => 'Acts 2:14, 22–33', 'psalm' => 'Ps 16:1–2, 5, 7–11', 'second' => '1 Pt 1:17–21', 'gospel' => 'Lk 24:13–35'],
                    4 => ['first' => 'Acts 2:14a, 36–41', 'psalm' => 'Ps 23:1–6', 'second' => '1 Pt 2:20b–25', 'gospel' => 'Jn 10:1–10'],
                    5 => ['first' => 'Acts 6:1–7', 'psalm' => 'Ps 33:1–2, 4–5, 18–19', 'second' => '1 Pt 2:4–9', 'gospel' => 'Jn 14:1–12'],
                    6 => ['first' => 'Acts 8:5–8, 14–17', 'psalm' => 'Ps 66:1–7, 16, 20', 'second' => '1 Pt 3:15–18', 'gospel' => 'Jn 14:15–21'],
                ];

                return $easterSundays[$week] ?? ['first' => 'Acts 2:42–47', 'psalm' => 'Ps 118:2–4, 13–15, 22–24', 'second' => '1 Pt 1:3–9', 'gospel' => 'Jn 20:19–31'];
            }

            return ['first' => 'Acts 4:1–12', 'psalm' => 'Ps 118:1–2, 4, 22–27', 'gospel' => 'Jn 21:1–14'];
        }

        if ($season === 'Christmas') {
            return ['first' => '1 Jn 2:22–28', 'psalm' => 'Ps 98:1–4', 'gospel' => 'Jn 1:19–28'];
        }

        // Ordinary Time
        if ($isSunday) {
            return [
                'first' => "Ordinary Time Wk {$week} (Year {$sundayCycle})",
                'psalm' => 'Responsorial Psalm of the Sunday',
                'second' => 'Apostolic Reading (Year '.$sundayCycle.')',
                'gospel' => match ($sundayCycle) {
                    'A' => 'Gospel according to St. Matthew',
                    'B' => 'Gospel according to St. Mark',
                    default => 'Gospel according to St. Luke',
                },
            ];
        }

        return [
            'first' => "Weekday Lectionary Year {$weekdayCycle} (Wk {$week})",
            'psalm' => 'Responsorial Psalm of the Day',
            'gospel' => 'Daily Synoptic Gospel',
        ];
    }

    private function firstSundayOfAdvent(int $year): CarbonImmutable
    {
        $nov30 = CarbonImmutable::create($year, 11, 30, 0, 0, 0, 'Africa/Accra');
        $dow = $nov30->dayOfWeek; // 0 = Sun ... 6 = Sat

        if ($dow === 0) {
            return $nov30;
        }
        if ($dow <= 3) {
            return $nov30->subDays($dow);
        }

        return $nov30->addDays(7 - $dow);
    }

    private function baptismOfTheLord(CarbonImmutable $epiphany): CarbonImmutable
    {
        // Sunday after Epiphany (Jan 6)
        $dow = $epiphany->dayOfWeek;

        return $dow === 0 ? $epiphany->addDays(7) : $epiphany->addDays(7 - $dow);
    }

    private function easterSunday(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'Africa/Accra');
    }

    private function ordinal(int $number): string
    {
        $mod100 = $number % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return $number.'th';
        }

        return match ($number % 10) {
            1 => $number.'st',
            2 => $number.'nd',
            3 => $number.'rd',
            default => $number.'th',
        };
    }

    private function colorLabel(string $color): string
    {
        return match ($color) {
            'violet' => 'Violet',
            'white' => 'White / Gold',
            'red' => 'Red',
            'green' => 'Green',
            'rose' => 'Rose',
            default => 'Green',
        };
    }
}
