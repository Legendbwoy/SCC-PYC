<?php

declare(strict_types=1);

namespace App\Support\Liturgical;

use App\Support\Shared\SystemSettingService;

/**
 * Curated Catholic Apologetics, FAQ, and Faith-Revival Knowledge Base
 * grounded in Sacred Scripture and the Catechism of the Catholic Church (CCC).
 */
class CatholicApologeticsCatalog
{
    public const CUSTOM_FAQS_SETTING_KEY = 'apologetics.custom_faqs';

    /**
     * @return list<array{id: string, category: string, question: string, keywords: list<string>, answer: string, scripture: string, ccc: string, related?: list<string>, custom?: bool}>
     */
    public static function all(SystemSettingService $settingService): array
    {
        return array_merge(self::customFaqs($settingService), self::builtInFaqs());
    }

    /**
     * @return list<array{id: string, category: string, question: string, keywords: list<string>, answer: string, scripture: string, ccc: string, custom: bool}>
     */
    public static function customFaqs(SystemSettingService $settingService): array
    {
        $raw = $settingService->get(self::CUSTOM_FAQS_SETTING_KEY, []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (! is_array($item) || empty($item['question']) || empty($item['answer'])) {
                continue;
            }
            $out[] = [
                'id' => (string) ($item['id'] ?? uniqid('faq_', true)),
                'category' => (string) ($item['category'] ?? 'Parish & Youth Faith'),
                'question' => (string) $item['question'],
                'keywords' => array_values(array_filter(array_map('trim', (array) ($item['keywords'] ?? [])))),
                'answer' => (string) $item['answer'],
                'scripture' => (string) ($item['scripture'] ?? ''),
                'ccc' => (string) ($item['ccc'] ?? ''),
                'custom' => true,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id: string, category: string, question: string, keywords: list<string>, answer: string, scripture: string, ccc: string}>
     */
    public static function builtInFaqs(): array
    {
        return [
            [
                'id' => 'mary_statues',
                'category' => 'Catholic Apologetics',
                'question' => 'Do Catholics worship Mary or statues (idolatry)?',
                'keywords' => ['mary', 'worship', 'statue', 'statues', 'idol', 'idolatry', 'images', 'graven', 'venerate'],
                'answer' => 'No. Catholics worship God alone (adoration/latria). We honor (venerate/dulia) Mary as the Mother of Jesus because God Himself honored her first—just as we keep photos of loved ones without worshipping the paper. In Scripture, God even commanded sculpted cherubim on the Ark of the Covenant (Exodus 25:18) and the bronze serpent (Numbers 21:8)—the sin is worshipping a statue as a god, not using sacred art to lift our minds to Christ.',
                'scripture' => 'Luke 1:28, 1:48; Exodus 25:18-20',
                'ccc' => 'CCC 971, 2131-2132',
            ],
            [
                'id' => 'praying_to_saints',
                'category' => 'Catholic Apologetics',
                'question' => 'Why do Catholics ask Saints to pray for us instead of going straight to Jesus?',
                'keywords' => ['saints', 'pray to saints', 'intercession', 'mediator', 'dead', 'timothy', 'necromancy'],
                'answer' => 'Asking a Saint to pray for us is exactly like asking a friend at church to pray for you—except the Saints in heaven are alive in Christ and perfected in love! Jesus is the one Mediator of salvation (1 Tim 2:5), and He invites His Body to pray for one another (1 Tim 2:1, James 5:16). Revelation 5:8 shows the elders in heaven offering the prayers of the saints before God.',
                'scripture' => 'Revelation 5:8; James 5:16; Hebrews 12:1; Luke 20:38',
                'ccc' => 'CCC 956, 2683',
            ],
            [
                'id' => 'confession_priest',
                'category' => 'Catholic Apologetics',
                'question' => 'Why confess sins to a Priest instead of directly to God?',
                'keywords' => ['confession', 'priest', 'forgive', 'sins', 'reconciliation', 'penance', 'absolution'],
                'answer' => 'Only God forgives sins—and Jesus Himself chose to entrust His ministry of forgiveness to His Apostles! On Easter night, Jesus breathed on them and said: "Whose sins you forgive are forgiven them" (John 20:21-23). Confessing to a priest gives us the audible assurance of Christ’s mercy, spiritual guidance, and grace to overcome recurring sin.',
                'scripture' => 'John 20:21-23; 2 Corinthians 5:18; James 5:16',
                'ccc' => 'CCC 1441-1445, 1461',
            ],
            [
                'id' => 'eucharist_real_presence',
                'category' => 'Catholic Apologetics',
                'question' => 'Is the Eucharist truly the Body & Blood of Jesus, or just a symbol?',
                'keywords' => ['eucharist', 'communion', 'body', 'blood', 'bread', 'wine', 'symbol', 'real presence', 'transubstantiation', 'mass'],
                'answer' => 'Jesus meant it literally: "My flesh is true food, and my blood is true drink" (John 6:55). When disciples walked away over this hard teaching, Jesus did NOT say "Wait, it’s just a symbol"—He turned to the Twelve and asked if they would leave too (John 6:66-67). At the Last Supper He declared, "This is my body" (Luke 22:19), and St. Paul warns against receiving unworthily (1 Cor 11:27-29).',
                'scripture' => 'John 6:51-68; Luke 22:19-20; 1 Corinthians 11:23-29',
                'ccc' => 'CCC 1373-1381',
            ],
            [
                'id' => 'bible_73_books',
                'category' => 'Catholic Apologetics',
                'question' => 'Why does the Catholic Bible have 73 books instead of 66?',
                'keywords' => ['73', '66', 'books', 'bible', 'apocrypha', 'deuterocanonical', 'tobit', 'maccabees', 'canon', 'added'],
                'answer' => 'Catholics did not "add" 7 books—the 73-book canon was the original Christian Bible! Jesus and the Apostles quoted the Greek Old Testament (the Septuagint), which included Tobit, Judith, Wisdom, Sirach, Baruch, and 1 & 2 Maccabees. The Catholic Church formally affirmed all 73 books at the Councils of Rome (382), Hippo (393), and Carthage (397). Those 7 books were only removed during the 16th-century Reformation.',
                'scripture' => '2 Maccabees 12:46; Hebrews 11:35 (alluding to 2 Macc 7)',
                'ccc' => 'CCC 120, 138',
            ],
            [
                'id' => 'purgatory_dead',
                'category' => 'Catholic Apologetics',
                'question' => 'Why do Catholics believe in Purgatory and pray for the dead?',
                'keywords' => ['purgatory', 'dead', 'pray for the dead', 'souls', 'fire', 'purification'],
                'answer' => 'Nothing unclean can enter heaven (Revelation 21:27). Purgatory is not a "second chance" after rejection of God—it is the final, merciful purification of those who die in God’s friendship but still need healing from attachment to sin. St. Paul speaks of being saved "as through fire" (1 Cor 3:13-15), and Scripture praises praying for the dead (2 Maccabees 12:46).',
                'scripture' => '1 Corinthians 3:13-15; Revelation 21:27; 2 Maccabees 12:46',
                'ccc' => 'CCC 1030-1032',
            ],
            [
                'id' => 'pope_peter',
                'category' => 'Catholic Apologetics',
                'question' => 'Why do Catholics have a Pope and believe Peter was the first leader?',
                'keywords' => ['pope', 'peter', 'rock', 'keys', 'papacy', 'vatican', 'francis', 'bishop of rome'],
                'answer' => 'Jesus personally renamed Simon to "Cephas/Peter" (Rock) and promised: "On this rock I will build my Church... I will give you the keys of the kingdom of heaven" (Matthew 16:18-19), echoing the royal steward’s keys in Isaiah 22:22. After the Resurrection, Jesus specifically commanded Peter three times: "Feed my sheep" (John 21:15-17).',
                'scripture' => 'Matthew 16:18-19; Isaiah 22:22; John 21:15-17',
                'ccc' => 'CCC 880-882',
            ],
            [
                'id' => 'infant_baptism',
                'category' => 'Catholic Apologetics',
                'question' => 'Why do Catholics baptize babies / infants?',
                'keywords' => ['infant', 'baby', 'babies', 'baptism', 'baptize', 'children'],
                'answer' => 'Baptism is God’s free gift of grace, not a human achievement. In the New Testament, entire households—including children—were baptized (Acts 16:15, 16:33; 1 Cor 1:16). Just as circumcision brought infants into the Old Covenant at 8 days old, Baptism (Colossians 2:11-12) brings children into Christ’s New Covenant family, and Jesus said: "Let the children come to me" (Mark 10:14).',
                'scripture' => 'Acts 16:15, 16:33; Colossians 2:11-12; Mark 10:14',
                'ccc' => 'CCC 1250-1252',
            ],
            [
                'id' => 'faith_and_works',
                'category' => 'Catholic Apologetics',
                'question' => 'Are we saved by Faith Alone or Faith and Works?',
                'keywords' => ['faith alone', 'works', 'saved', 'salvation', 'james', 'grace', 'paul'],
                'answer' => 'Catholics believe we are saved by God’s grace through faith working in love (Galatians 5:6). We cannot earn salvation by works—yet genuine saving faith always bears fruit in love and obedience. St. James explicitly writes: "A person is justified by works and not by faith alone" (James 2:24), and Jesus teaches that love for the poor and obedience to His commands matter eternally (Matthew 25:31-46).',
                'scripture' => 'James 2:14-26; Galatians 5:6; Ephesians 2:8-10',
                'ccc' => 'CCC 1996-2005',
            ],
            [
                'id' => 'rosary_repetition',
                'category' => 'Catholic Apologetics',
                'question' => 'Doesn’t the Bible forbid repetitive prayers like the Rosary (Matthew 6:7)?',
                'keywords' => ['rosary', 'repetition', 'vain', 'hail mary', 'matthew 6', 'repeat'],
                'answer' => 'Jesus warned against "babbling like the pagans" (empty, mechanical magic formulas), NOT heartfelt repeated prayer! In Gethsemane, Jesus Himself prayed the same words three times (Matthew 26:44), Psalm 136 repeats "His mercy endures forever" 26 times, and angels in heaven endlessly cry "Holy, Holy, Holy" (Revelation 4:8). In the Rosary, our lips pray Scripture while our heart meditates on the life of Jesus.',
                'scripture' => 'Matthew 26:44; Psalm 136; Revelation 4:8; Luke 1:28, 42',
                'ccc' => 'CCC 2676-2678, 2708',
            ],
            [
                'id' => 'faith_revival_dryness',
                'category' => 'Faith Revival',
                'question' => 'I feel spiritually dry, distant from God, or discouraged. How do I revive my faith?',
                'keywords' => ['dry', 'distant', 'discouraged', 'revive', 'revival', 'weak', 'tired', 'lost', 'backslide', 'cold'],
                'answer' => 'Every great saint—even St. Teresa of Calcutta—walked through seasons of dryness. Feelings come and go, but God’s faithfulness never moves! Start small today: 1) Go to Confession to clear any burden, 2) Spend 10 quiet minutes before the Tabernacle or in Adoration, 3) Read 1 Psalm or 5 minutes of the Gospel daily, and 4) Stay connected to your CYC community—we weren’t made to walk alone.',
                'scripture' => 'Psalm 42:1-11; Romans 8:38-39; Matthew 11:28',
                'ccc' => 'CCC 2729-2733',
            ],
            [
                'id' => 'faith_revival_temptation',
                'category' => 'Faith Revival',
                'question' => 'How can a Catholic youth overcome temptation, peer pressure, and stay pure?',
                'keywords' => ['temptation', 'peer pressure', 'purity', 'sin', 'lust', 'social media', 'youth', 'strong'],
                'answer' => 'Temptation itself is NOT a sin—it is a battleground where grace makes you stronger! Protect your peace: 1) Cut off near occasions of sin (especially late-night phone scrolling), 2) Pray a quick "Jesus, Son of David, have mercy on me" the instant temptation hits, 3) Receive the Eucharist and Confession regularly, and 4) Remember St. Paul’s promise that God always provides a way out (1 Cor 10:13).',
                'scripture' => '1 Corinthians 10:13; 1 Timothy 4:12; Psalm 119:9',
                'ccc' => 'CCC 2340, 2520, 2846-2849',
            ],
            [
                'id' => 'faith_revival_prayer_habit',
                'category' => 'Faith Revival',
                'question' => 'How do I build a consistent daily prayer life when I am busy with school or work?',
                'keywords' => ['pray', 'prayer', 'habit', 'busy', 'daily', 'lectio', 'routine', 'morning'],
                'answer' => 'Anchor prayer to things you already do every day: 1) Offer your day to God for 60 seconds right when you wake up, 2) Pray one decade of the Rosary (just 3 minutes!) while commuting or walking, 3) Read today’s Daily Mass Gospel on our portal, and 4) Whisper a short "Thank you, Lord, forgive my failings" before sleep. Consistency beats length!',
                'scripture' => '1 Thessalonians 5:16-18; Mark 1:35',
                'ccc' => 'CCC 2697-2699',
            ],
            [
                'id' => 'faith_revival_ministry',
                'category' => 'Faith Revival',
                'question' => 'Why should I serve in youth ministries like KNOLTA, Choir, Lectors, or Ushers?',
                'keywords' => ['ministry', 'serve', 'knolta', 'choir', 'lector', 'usher', 'cyc', 'purpose'],
                'answer' => 'St. Peter reminds us: "As each one has received a gift, use it to serve one another as good stewards of God’s varied grace" (1 Peter 4:10). Serving at the altar (KNOLTA), singing like St. Cecilia, proclaiming the Word, or welcoming parishioners turns faith from theory into living love—and builds lifelong Christian friendships!',
                'scripture' => '1 Peter 4:10; Colossians 3:23-24',
                'ccc' => 'CCC 900, 1143',
            ],
        ];
    }

    /**
     * Find the best matching FAQ(s) for a user query using keyword & phrase scoring.
     *
     * @return array{best: array<string, mixed>|null, related: list<array<string, mixed>>}
     */
    public static function search(string $query, SystemSettingService $settingService): array
    {
        $clean = strtolower(trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $query) ?? $query));
        $tokens = array_values(array_filter(explode(' ', $clean), static fn (string $w): bool => strlen($w) >= 3));

        $all = self::all($settingService);
        $scored = [];

        foreach ($all as $item) {
            $score = 0;
            $qLower = strtolower($item['question']);
            $aLower = strtolower($item['answer']);

            foreach ($item['keywords'] as $kw) {
                $kwLower = strtolower($kw);
                if ($kwLower !== '' && str_contains($clean, $kwLower)) {
                    $score += str_contains($kwLower, ' ') ? 12 : 8;
                }
            }

            foreach ($tokens as $tok) {
                if (str_contains($qLower, $tok)) {
                    $score += 4;
                } elseif (str_contains($aLower, $tok)) {
                    $score += 1;
                }
            }

            if ($score > 0) {
                $scored[] = ['score' => $score, 'item' => $item];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $best = $scored[0]['item'] ?? null;
        $related = array_values(array_map(
            static fn (array $row): array => $row['item'],
            array_slice($scored, 1, 3)
        ));

        if ($related === [] && $all !== []) {
            $related = array_slice(array_values(array_filter($all, static fn (array $i): bool => $best === null || $i['id'] !== $best['id'])), 0, 3);
        }

        return [
            'best' => $best,
            'related' => $related,
        ];
    }
}
