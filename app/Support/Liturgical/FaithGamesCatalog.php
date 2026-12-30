<?php

declare(strict_types=1);

namespace App\Support\Liturgical;

use App\Support\Shared\SystemSettingService;

/**
 * Curated Catholic Trivia, Saints Guessing, Liturgical Match, and Daily Scripture Puzzles
 * for St. Cecilia Catholic Church Youth Council (SCC-CYC).
 */
class FaithGamesCatalog
{
    public const CUSTOM_TRIVIA_SETTING_KEY = 'games.custom_trivia_questions';
    public const CUSTOM_WHO_AM_I_SETTING_KEY = 'games.custom_who_am_i';

    /**
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom?: bool}>
     */
    public static function allTriviaQuestions(SystemSettingService $settingService): array
    {
        return array_merge(
            self::customTriviaQuestions($settingService),
            self::triviaQuestions(),
            FaithGamesExpandedBank::generate(),
        );
    }

    /**
     * Shuffles a trivia question's options while keeping the correct answer index accurate.
     *
     * @param  array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom?: bool}  $q
     * @return array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom?: bool}
     */
    public static function shuffleOptions(array $q): array
    {
        $options = array_values($q['options'] ?? []);
        $correctIdx = (int) ($q['answer'] ?? 0);
        if ($options === [] || ! array_key_exists($correctIdx, $options)) {
            return $q;
        }

        $correctText = $options[$correctIdx];
        shuffle($options);
        $newIdx = array_search($correctText, $options, true);
        $q['options'] = $options;
        $q['answer'] = $newIdx === false ? 0 : (int) $newIdx;

        return $q;
    }

    /**
     * Selects a diverse, non-repetitive set of questions (avoiding duplicate question templates in the same batch).
     *
     * @param  list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom?: bool}>  $pool
     * @param  list<string>  $excludeIds
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom?: bool}>
     */
    public static function pickDiverseQuestions(array $pool, int $count, array $excludeIds = []): array
    {
        $unseen = $pool;
        $seen = [];
        if ($excludeIds !== []) {
            $excludeLookup = array_flip($excludeIds);
            $unseen = [];
            foreach ($pool as $q) {
                if (isset($excludeLookup[$q['id']])) {
                    $seen[] = $q;
                } else {
                    $unseen[] = $q;
                }
            }
        }

        shuffle($unseen);
        shuffle($seen);
        $orderedPool = array_merge($unseen, $seen);

        $selected = [];
        $seenPrefixes = [];
        $overflow = [];

        foreach ($orderedPool as $q) {
            $prefix = mb_strtolower(mb_substr(trim((string) ($q['question'] ?? '')), 0, 26));
            if (isset($seenPrefixes[$prefix])) {
                $overflow[] = $q;
                continue;
            }
            $seenPrefixes[$prefix] = true;
            $selected[] = self::shuffleOptions($q);
            if (count($selected) >= $count) {
                break;
            }
        }

        if (count($selected) < $count) {
            foreach ($overflow as $q) {
                $selected[] = self::shuffleOptions($q);
                if (count($selected) >= $count) {
                    break;
                }
            }
        }

        return $selected;
    }

    /**
     * Returns a balanced, randomized subset (plus all custom questions) for fast page load & offline caching.
     *
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom?: bool}>
     */
    public static function sampledTriviaQuestions(SystemSettingService $settingService, int $perCategory = 45): array
    {
        $custom = array_map([self::class, 'shuffleOptions'], self::customTriviaQuestions($settingService));
        $pool = array_merge(self::triviaQuestions(), FaithGamesExpandedBank::generate());

        $byCat = [];
        foreach ($pool as $q) {
            $byCat[$q['category']][] = $q;
        }

        $sampled = $custom;
        foreach ($byCat as $items) {
            foreach (self::pickDiverseQuestions($items, $perCategory) as $item) {
                $sampled[] = $item;
            }
        }

        return $sampled;
    }

    public static function totalTriviaBankCount(SystemSettingService $settingService): int
    {
        return count(self::customTriviaQuestions($settingService))
            + count(self::triviaQuestions())
            + count(FaithGamesExpandedBank::generate());
    }

    /**
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string, custom: bool}>
     */
    public static function customTriviaQuestions(SystemSettingService $settingService): array
    {
        $raw = $settingService->get(self::CUSTOM_TRIVIA_SETTING_KEY, []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item) || empty($item['question']) || ! is_array($item['options'] ?? null) || count($item['options']) < 2) {
                continue;
            }
            $out[] = [
                'id' => (string) ($item['id'] ?? uniqid('custom_', true)),
                'category' => (string) ($item['category'] ?? 'Saints & St. Cecilia'),
                'level' => (string) ($item['level'] ?? 'Beginner'),
                'question' => (string) $item['question'],
                'options' => array_values(array_map('strval', $item['options'])),
                'answer' => (int) ($item['answer'] ?? 0),
                'note' => (string) ($item['note'] ?? ''),
                'custom' => true,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id: string, name: string, clues: list<string>, bio: string, custom?: bool}>
     */
    public static function allWhoAmIChallenges(SystemSettingService $settingService): array
    {
        return array_merge(self::customWhoAmIChallenges($settingService), self::whoAmIChallenges());
    }

    /**
     * @return list<array{id: string, name: string, clues: list<string>, bio: string, custom: bool}>
     */
    public static function customWhoAmIChallenges(SystemSettingService $settingService): array
    {
        $raw = $settingService->get(self::CUSTOM_WHO_AM_I_SETTING_KEY, []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item) || empty($item['name']) || ! is_array($item['clues'] ?? null) || count($item['clues']) < 3) {
                continue;
            }
            $out[] = [
                'id' => (string) ($item['id'] ?? uniqid('who_', true)),
                'name' => (string) $item['name'],
                'clues' => array_values(array_slice(array_map('strval', $item['clues']), 0, 3)),
                'bio' => (string) ($item['bio'] ?? ''),
                'custom' => true,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id: string, title: string, subtitle: string, steps: list<string>, note: string}>
     */
    public static function massOrderSequences(): array
    {
        return [
            [
                'id' => 'order_of_mass',
                'title' => 'Order of Holy Mass',
                'subtitle' => 'Arrange the main parts of the Roman Rite Mass from start to finish:',
                'steps' => [
                    'Entrance Procession & Greeting',
                    'Penitential Act & Gloria',
                    'First Reading, Psalm & Second Reading',
                    'Gospel Proclamation & Homily',
                    'Creed & Prayer of the Faithful',
                    'Offertory & Eucharistic Prayer (Consecration)',
                    'Our Father, Sign of Peace & Holy Communion',
                    'Final Blessing & Dismissal ("Go in peace")',
                ],
                'note' => 'Every Sunday Mass moves from the Liturgy of the Word to the Liturgy of the Eucharist before sending us out to serve.',
            ],
            [
                'id' => 'knolta_procession',
                'title' => 'KNOLTA Entrance Procession Order',
                'subtitle' => 'Arrange the Entrance Procession order according to the GIRM:',
                'steps' => [
                    'Thurifer (with smoking thurible & boat bearer)',
                    'Cross Bearer (Crucifer) flanked by Candle Bearers',
                    'Other Altar Servers (Acolytes)',
                    'Lector (carrying the Book of the Gospels if no Deacon)',
                    'Deacon (if present, carrying the Book of the Gospels)',
                    'Celebrating Priest (Presider)',
                ],
                'note' => 'The Thurifer leads the way with incense, followed by the Cross of Christ flanked by candles, and lastly the Priest.',
            ],
        ];
    }

    /**
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string}>
     */
    public static function triviaQuestions(): array
    {
        return [
            // --- SAINTS & ST. CECILIA ---
            ['id' => 't1', 'category' => 'Saints & St. Cecilia', 'level' => 'Beginner', 'question' => 'St. Cecilia is the patron saint of which ministry?', 'options' => ['Musicians and Church Music', 'Soldiers and Guards', 'Builders and Carpenters', 'Travellers and Sailors'], 'answer' => 0, 'note' => 'St. Cecilia sang in her heart to the Lord even on her wedding day and is honored as the Patroness of Musicians.'],
            ['id' => 't2', 'category' => 'Saints & St. Cecilia', 'level' => 'Beginner', 'question' => 'On which date does the Catholic Church celebrate the Memorial of St. Cecilia?', 'options' => ['November 22', 'October 4', 'August 15', 'December 8'], 'answer' => 0, 'note' => 'The Feast/Memorial of St. Cecilia, Virgin and Martyr, is celebrated every November 22.'],
            ['id' => 't3', 'category' => 'Saints & St. Cecilia', 'level' => 'Beginner', 'question' => 'Who is the patron saint of Altar Servers (like KNOLTA)?', 'options' => ['St. Tarcisius', 'St. Luke', 'St. Thomas Aquinas', 'St. Ambrose'], 'answer' => 0, 'note' => 'St. Tarcisius was a young Roman acolyte who gave his life protecting the Holy Eucharist.'],
            ['id' => 't4', 'category' => 'Saints & St. Cecilia', 'level' => 'Beginner', 'question' => 'Which young saint is known as the "Patron of Youth" and founder of the Salesians?', 'options' => ['St. John Bosco', 'St. Benedict', 'St. Jerome', 'St. Augustine'], 'answer' => 0, 'note' => 'St. John Bosco (Don Bosco) dedicated his life to educating and mentoring young people with joy and faith.'],
            ['id' => 't5', 'category' => 'Saints & St. Cecilia', 'level' => 'Intermediate', 'question' => 'Who is the first millennial saint canonized by the Catholic Church?', 'options' => ['St. Carlo Acutis', 'St. Dominic Savio', 'St. Kizito', 'St. Aloysius Gonzaga'], 'answer' => 0, 'note' => 'Carlo Acutis used his computer skills to document Eucharistic miracles and called the Eucharist his "highway to heaven."'],
            ['id' => 't21', 'category' => 'Saints & St. Cecilia', 'level' => 'Intermediate', 'question' => 'Who was the husband of St. Cecilia whom she led to Christian baptism?', 'options' => ['St. Valerian', 'St. Sebastian', 'St. Lawrence', 'St. Pancras'], 'answer' => 0, 'note' => 'St. Valerian and his brother Tiburtius were both converted through St. Cecilia’s witness and baptized by Pope Urban I.'],
            ['id' => 't22', 'category' => 'Saints & St. Cecilia', 'level' => 'Intermediate', 'question' => 'Which African martyr was only 14 years old when he died joyfully for Christ in Uganda (1886)?', 'options' => ['St. Kizito', 'St. Cyprian', 'St. Athanasius', 'St. Moses the Black'], 'answer' => 0, 'note' => 'St. Kizito was the youngest of the Martyrs of Uganda and is patron of children and youth.'],
            ['id' => 't23', 'category' => 'Saints & St. Cecilia', 'level' => 'Scholar', 'question' => 'Which 16th-century Roman sculptor carved the famous marble statue of St. Cecilia in Trastevere?', 'options' => ['Stefano Maderno', 'Gian Lorenzo Bernini', 'Michelangelo', 'Donatello'], 'answer' => 0, 'note' => 'Stefano Maderno sculpted St. Cecilia’s statue in 1600 after her incorrupt body was observed in 1599.'],
            ['id' => 't24', 'category' => 'Saints & St. Cecilia', 'level' => 'Scholar', 'question' => 'Which 4th-century North African bishop wrote "Confessions" and "The City of God"?', 'options' => ['St. Augustine of Hippo', 'St. Cyril of Alexandria', 'St. John Chrysostom', 'St. Gregory Nazianzen'], 'answer' => 0, 'note' => 'St. Augustine of Hippo (born in present-day Algeria) is one of the greatest Doctors of the Church.'],

            // --- BIBLE & GOSPEL ---
            ['id' => 't6', 'category' => 'Bible & Gospel', 'level' => 'Beginner', 'question' => 'How many books are in the complete Catholic Bible?', 'options' => ['73 books', '66 books', '70 books', '77 books'], 'answer' => 0, 'note' => 'The Catholic canon contains 46 Old Testament books (including the 7 Deuterocanonical books) and 27 New Testament books.'],
            ['id' => 't7', 'category' => 'Bible & Gospel', 'level' => 'Beginner', 'question' => 'In which Gospel do we find the Beatitudes ("Blessed are the poor in spirit...") on the Mount?', 'options' => ['Gospel of Matthew (Ch. 5)', 'Gospel of Mark (Ch. 1)', 'Gospel of John (Ch. 3)', 'Acts of the Apostles'], 'answer' => 0, 'note' => 'Jesus teaches the Eight Beatitudes at the start of the Sermon on the Mount in Matthew 5:1-12.'],
            ['id' => 't8', 'category' => 'Bible & Gospel', 'level' => 'Beginner', 'question' => 'Who said, "Let no one despise your youth, but set the believers an example in speech and conduct"?', 'options' => ['St. Paul to Timothy', 'St. Peter to John', 'Moses to Joshua', 'Elijah to Elisha'], 'answer' => 0, 'note' => '1 Timothy 4:12 is a foundational verse for Catholic Youth Councils worldwide!'],
            ['id' => 't9', 'category' => 'Bible & Gospel', 'level' => 'Intermediate', 'question' => 'Which Deuterocanonical book tells of the Archangel Raphael guiding Tobias on his journey?', 'options' => ['Book of Tobit', 'Book of Judith', 'Book of Baruch', 'Book of Wisdom'], 'answer' => 0, 'note' => 'In the Book of Tobit, St. Raphael accompanies Tobias and heals Tobit’s blindness.'],
            ['id' => 't10', 'category' => 'Bible & Gospel', 'level' => 'Beginner', 'question' => 'What was the first miracle Jesus performed according to the Gospel of John?', 'options' => ['Turning water into wine at Cana', 'Walking on water', 'Healing Bartimaeus', 'Feeding 5,000'], 'answer' => 0, 'note' => 'At the Wedding at Cana (John 2), Jesus turned water into wine at the intercession of Mary.'],
            ['id' => 't11', 'category' => 'Bible & Gospel', 'level' => 'Beginner', 'question' => 'Which Psalm begins with "The Lord is my shepherd; there is nothing I shall want"?', 'options' => ['Psalm 23', 'Psalm 51', 'Psalm 91', 'Psalm 150'], 'answer' => 0, 'note' => 'Psalm 23 (22 in the Douay-Rheims numbering) is one of the most beloved Responsorial Psalms.'],
            ['id' => 't25', 'category' => 'Bible & Gospel', 'level' => 'Intermediate', 'question' => 'Which Gospel writer was a physician and also authored the Acts of the Apostles?', 'options' => ['St. Luke', 'St. Mark', 'St. Matthew', 'St. John'], 'answer' => 0, 'note' => 'St. Luke wrote both the third Gospel and Acts, highlighting Christ’s mercy and the Holy Spirit.'],
            ['id' => 't26', 'category' => 'Bible & Gospel', 'level' => 'Intermediate', 'question' => 'Who was the brave Israelite woman in the Deuterocanonical books who saved her city from Holofernes?', 'options' => ['Judith', 'Esther', 'Ruth', 'Deborah'], 'answer' => 0, 'note' => 'The Book of Judith celebrates faith, prayer, and courage in defending God’s people.'],
            ['id' => 't27', 'category' => 'Bible & Gospel', 'level' => 'Scholar', 'question' => 'In 2 Maccabees 12:46, what Catholic practice is explicitly praised as "a holy and pious thought"?', 'options' => ['Praying for the dead', 'Fasting on Fridays', 'Anointing with oil', 'Building synagogues'], 'answer' => 0, 'note' => 'Judas Maccabeus offered prayers and sacrifice for fallen soldiers, grounding Catholic prayer for the faithful departed.'],
            ['id' => 't28', 'category' => 'Bible & Gospel', 'level' => 'Scholar', 'question' => 'Which Old Testament prophet foretold that the Messiah would be born in Bethlehem (Micah 5:2)?', 'options' => ['Micah', 'Amos', 'Obadiah', 'Haggai'], 'answer' => 0, 'note' => 'Micah 5:2 ("O Bethlehem Ephrathah...") is quoted by the chief priests in Matthew 2:5-6.'],

            // --- THE MASS & LITURGY ---
            ['id' => 't12', 'category' => 'The Mass & Liturgy', 'level' => 'Beginner', 'question' => 'Which liturgical vestment color is worn on Pentecost Sunday and on Feasts of Martyrs like St. Cecilia?', 'options' => ['Red', 'Green', 'Violet', 'Rose'], 'answer' => 0, 'note' => 'Red symbolizes the fire of the Holy Spirit and the blood of the Martyrs.'],
            ['id' => 't13', 'category' => 'The Mass & Liturgy', 'level' => 'Beginner', 'question' => 'What is the vessel called that holds the incense burned by the Thurifer at Mass?', 'options' => ['Thurible (Censer)', 'Monstrance', 'Ciborium', 'Paten'], 'answer' => 0, 'note' => 'The Thurifer carries the thurible (censer) while the Boat Bearer carries the incense boat.'],
            ['id' => 't14', 'category' => 'The Mass & Liturgy', 'level' => 'Beginner', 'question' => 'Which prayer is sung or recited right after the Second Reading before the Gospel?', 'options' => ['Gospel Acclamation (Alleluia)', 'Gloria', 'Sanctus', 'Agnus Dei'], 'answer' => 0, 'note' => 'Everyone stands for the Gospel Acclamation ("Alleluia") except during Lent when a Lenten acclamation is used.'],
            ['id' => 't15', 'category' => 'The Mass & Liturgy', 'level' => 'Intermediate', 'question' => 'During which two Sundays of the year may Rose vestments be worn?', 'options' => ['Gaudete Sunday (Advent) & Laetare Sunday (Lent)', 'Palm Sunday & Easter', 'Trinity & Christ the King', 'Ascension & Pentecost'], 'answer' => 0, 'note' => 'Rose is worn on the 3rd Sunday of Advent (Gaudete) and 4th Sunday of Lent (Laetare).'],
            ['id' => 't16', 'category' => 'The Mass & Liturgy', 'level' => 'Intermediate', 'question' => 'What does GIRM stand for in Catholic liturgy?', 'options' => ['General Instruction of the Roman Missal', 'General Index of Roman Mysteries', 'Guide for International Religious Ministries', 'Gospel Instruction for Readers at Mass'], 'answer' => 0, 'note' => 'The GIRM sets out the official norms, postures, vessels, and ministries for celebrating Holy Mass.'],
            ['id' => 't29', 'category' => 'The Mass & Liturgy', 'level' => 'Intermediate', 'question' => 'What is the small linen cloth used to wipe the chalice and paten during Mass called?', 'options' => ['Purificator', 'Corporal', 'Pall', 'Amice'], 'answer' => 0, 'note' => 'The purificator wipes the chalice, while the corporal is spread flat on the altar beneath the vessels.'],
            ['id' => 't30', 'category' => 'The Mass & Liturgy', 'level' => 'Scholar', 'question' => 'What are the 3-year Sunday Lectionary cycles called?', 'options' => ['Year A (Matthew), Year B (Mark), Year C (Luke)', 'Year I, Year II, Year III', 'Alpha, Beta, Gamma', 'Paschal, Advent, Ordinary'], 'answer' => 0, 'note' => 'Year A features Matthew, Year B features Mark (with John 6), and Year C features Luke; John is read in Lent & Easter.'],
            ['id' => 't31', 'category' => 'The Mass & Liturgy', 'level' => 'Scholar', 'question' => 'What does the Latin phrase "Ite, missa est" at the end of Mass literally mean?', 'options' => ['Go, it is the dismissal (she is sent)', 'Peace be with you always', 'The Lord is truly risen', 'Thanks be to God'], 'answer' => 0, 'note' => 'The very word "Mass" (Missa) comes from this dismissal sending the faithful out on mission!'],

            // --- SACRAMENTS & CATECHISM ---
            ['id' => 't17', 'category' => 'Sacraments & Catechism', 'level' => 'Beginner', 'question' => 'Which three sacraments are called the Sacraments of Christian Initiation?', 'options' => ['Baptism, Confirmation, and Eucharist', 'Baptism, Penance, and Matrimony', 'Confirmation, Holy Orders, and Anointing', 'Eucharist, Penance, and Confirmation'], 'answer' => 0, 'note' => 'Through Baptism, Confirmation, and the Eucharist, the faithful receive the full foundations of Christian life.'],
            ['id' => 't18', 'category' => 'Sacraments & Catechism', 'level' => 'Beginner', 'question' => 'In the Rosary, which set of Mysteries includes the Agony in the Garden and the Crucifixion?', 'options' => ['Sorrowful Mysteries', 'Joyful Mysteries', 'Glorious Mysteries', 'Luminous Mysteries'], 'answer' => 0, 'note' => 'The Sorrowful Mysteries are traditionally prayed on Tuesdays and Fridays (and Sundays of Lent).'],
            ['id' => 't19', 'category' => 'Sacraments & Catechism', 'level' => 'Intermediate', 'question' => 'Who instituted the Luminous Mysteries (Mysteries of Light) of the Holy Rosary in 2002?', 'options' => ['Pope St. John Paul II', 'Pope Francis', 'Pope Benedict XVI', 'Pope St. Paul VI'], 'answer' => 0, 'note' => 'Pope St. John Paul II added the Luminous Mysteries (prayed on Thursdays) in Rosarium Virginis Mariae.'],
            ['id' => 't20', 'category' => 'Sacraments & Catechism', 'level' => 'Beginner', 'question' => 'What are the three Theological Virtues taught in the Catechism?', 'options' => ['Faith, Hope, and Charity (Love)', 'Prudence, Justice, and Fortitude', 'Poverty, Chastity, and Obedience', 'Prayer, Fasting, and Almsgiving'], 'answer' => 0, 'note' => '1 Corinthians 13:13 reminds us: "So faith, hope, love remain, these three; but the greatest of these is love."'],
            ['id' => 't32', 'category' => 'Sacraments & Catechism', 'level' => 'Intermediate', 'question' => 'Which four Cardinal Virtues are taught in the Catechism?', 'options' => ['Prudence, Justice, Fortitude, and Temperance', 'Faith, Hope, Love, and Mercy', 'Wisdom, Counsel, Piety, and Fear of the Lord', 'Humility, Chastity, Meekness, and Patience'], 'answer' => 0, 'note' => 'Prudence, Justice, Fortitude, and Temperance are the four human (cardinal) virtues upon which moral life hinges.'],
            ['id' => 't33', 'category' => 'Sacraments & Catechism', 'level' => 'Scholar', 'question' => 'Which three sacraments imprint an indelible spiritual "character" (seal) and can only be received once?', 'options' => ['Baptism, Confirmation, and Holy Orders', 'Baptism, Eucharist, and Matrimony', 'Confirmation, Penance, and Anointing', 'Eucharist, Holy Orders, and Penance'], 'answer' => 0, 'note' => 'The Catechism (CCC 1121) teaches that Baptism, Confirmation, and Holy Orders confer an eternal sacramental seal.'],
            ['id' => 't34', 'category' => 'Sacraments & Catechism', 'level' => 'Scholar', 'question' => 'What is the ordinary minister of the Sacrament of Confirmation in the Latin Rite?', 'options' => ['The Bishop', 'Any Deacon', 'A Catechist', 'A Godparent'], 'answer' => 0, 'note' => 'The Bishop is the ordinary minister of Confirmation, though a priest may confirm with faculty or in danger of death.'],
        ];
    }

    /**
     * @return list<array{name: string, clues: list<string>, bio: string}>
     */
    public static function whoAmIChallenges(): array
    {
        return [
            [
                'name' => 'St. Cecilia',
                'clues' => [
                    'I was a young noblewoman in Rome who consecrated my life to Christ.',
                    'I am honored as the Patroness of Musicians and Church Choirs.',
                    'Our parish and Youth Council bear my name, and my feast is November 22.',
                ],
                'bio' => 'Virgin and Martyr of the 3rd century, patroness of sacred music.',
            ],
            [
                'name' => 'St. Tarcisius',
                'clues' => [
                    'I was a young acolyte in 3rd-century Rome.',
                    'I was entrusted with carrying the Blessed Sacrament to imprisoned Christians.',
                    'I am the patron saint of Altar Servers (KNOLTA).',
                ],
                'bio' => 'Young martyr of the Eucharist and patron of altar servers.',
            ],
            [
                'name' => 'King David',
                'clues' => [
                    'I started as the youngest son tending sheep in Bethlehem.',
                    'I played the harp and composed many of the Psalms.',
                    'With a sling and a stone, I defeated the giant Goliath.',
                ],
                'bio' => 'Shepherd, Psalmist, and King of Israel.',
            ],
            [
                'name' => 'St. Peter',
                'clues' => [
                    'I was a fisherman on the Sea of Galilee named Simon.',
                    'Jesus gave me the keys of the Kingdom and renamed me "Rock."',
                    'I am recognized as the first Pope of the Catholic Church.',
                ],
                'bio' => 'Prince of the Apostles and first Bishop of Rome.',
            ],
            [
                'name' => 'Blessed Virgin Mary',
                'clues' => [
                    'The Angel Gabriel greeted me in Nazareth with "Hail, full of grace."',
                    'At Cana, I told the servers: "Do whatever He tells you."',
                    'I am the Mother of Jesus and Queen of the Most Holy Rosary.',
                ],
                'bio' => 'Mother of God and Mother of the Church.',
            ],
            [
                'name' => 'St. Paul',
                'clues' => [
                    'Before my conversion, I was a Pharisee named Saul from Tarsus.',
                    'I encountered the Risen Lord on the road to Damascus.',
                    'I wrote 13 New Testament letters, including 1 Timothy 4:12 for youth.',
                ],
                'bio' => 'Apostle to the Gentiles.',
            ],
            [
                'name' => 'St. John Bosco',
                'clues' => [
                    'I was an Italian priest who used magic tricks and music to gather street youth.',
                    'I founded the Salesian Society to educate and form young people.',
                    'I am widely known as the Father and Teacher of Youth.',
                ],
                'bio' => '19th-century priest and patron of Catholic youth.',
            ],
            [
                'name' => 'St. Kizito',
                'clues' => [
                    'I was the youngest of the Martyrs of Uganda, around age 14.',
                    'I was baptized by St. Charles Lwanga the night before our martyrdom.',
                    'I died joyfully for Christ in 1886 at Namugongo.',
                ],
                'bio' => 'Young African martyr and patron of children and youth.',
            ],
        ];
    }

    /**
     * @return list<array{prompt: string, color: string, badge: string, note: string}>
     */
    public static function liturgicalColorMatches(): array
    {
        return [
            ['prompt' => 'Ordinary Time (Most Sundays & Weekdays)', 'color' => 'Green', 'badge' => 'bg-emerald-600 text-white', 'note' => 'Green signifies Christian hope and steady growth in faith.'],
            ['prompt' => 'Advent & Lent (Seasons of Penance)', 'color' => 'Violet', 'badge' => 'bg-purple-700 text-white', 'note' => 'Violet symbolizes repentance, preparation, and prayerful waiting.'],
            ['prompt' => 'Christmas, Easter & Feast of Mary', 'color' => 'White / Gold', 'badge' => 'bg-amber-100 text-amber-900 border border-amber-300', 'note' => 'White and Gold celebrate joy, purity, and the glory of the Resurrection.'],
            ['prompt' => 'Pentecost, Good Friday & St. Cecilia Feast', 'color' => 'Red', 'badge' => 'bg-rose-600 text-white', 'note' => 'Red represents the fire of the Holy Spirit and Martyrdom.'],
            ['prompt' => 'Gaudete & Laetare Sundays', 'color' => 'Rose', 'badge' => 'bg-pink-400 text-white', 'note' => 'Rose marks the joyful midpoint of Advent and Lent.'],
            ['prompt' => 'Palm Sunday of the Passion', 'color' => 'Red', 'badge' => 'bg-rose-600 text-white', 'note' => 'Red is worn on Palm Sunday to honor Christ’s Passion.'],
            ['prompt' => 'Solemnity of All Saints (Nov 1)', 'color' => 'White / Gold', 'badge' => 'bg-amber-100 text-amber-900 border border-amber-300', 'note' => 'White is worn for all non-martyr saints and All Saints Day.'],
            ['prompt' => 'Feast of Sts. Peter & Paul (Apostles)', 'color' => 'Red', 'badge' => 'bg-rose-600 text-white', 'note' => 'Red honors the Apostles who shed their blood for Christ.'],
        ];
    }

    /**
     * @return list<array{reference: string, text: string}>
     */
    public static function dailyScriptureVerses(): array
    {
        return [
            ['reference' => '1 Timothy 4:12', 'text' => 'Let no one despise your youth but set the believers an example in speech and conduct'],
            ['reference' => 'Philippians 4:13', 'text' => 'I can do all things through Christ who strengthens me'],
            ['reference' => 'Psalm 23:1', 'text' => 'The Lord is my shepherd there is nothing I shall want'],
            ['reference' => 'Jeremiah 29:11', 'text' => 'For I know well the plans I have in mind for you declares the Lord'],
            ['reference' => 'Proverbs 3:5', 'text' => 'Trust in the Lord with all your heart and lean not on your own understanding'],
            ['reference' => 'Matthew 5:14', 'text' => 'You are the light of the world a city set on a mountain cannot be hidden'],
            ['reference' => 'Joshua 1:9', 'text' => 'Be strong and steadfast do not fear nor be dismayed for the Lord is with you'],
            ['reference' => 'Romans 8:28', 'text' => 'We know that all things work for good for those who love God'],
            ['reference' => 'John 14:6', 'text' => 'I am the way and the truth and the life says the Lord'],
            ['reference' => 'Psalm 150:6', 'text' => 'Let everything that has breath praise the Lord'],
        ];
    }
}
