<?php

declare(strict_types=1);

namespace App\Support\Liturgical;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Fetches and permanently caches actual Catholic Daily Mass Readings
 * (Universalis Catholic Lectionary + Douay-Rheims 73-book Catholic Bible fallback)
 * and formats natural liturgical pronunciation scripts for audio narration.
 */
class ScriptureTextService
{
    /**
     * @var array<string, array{api: string, spoken: string}>
     */
    private const CATHOLIC_BOOKS = [
        'Gn' => ['api' => 'Genesis', 'spoken' => 'the Book of Genesis'],
        'Gen' => ['api' => 'Genesis', 'spoken' => 'the Book of Genesis'],
        'Ex' => ['api' => 'Exodus', 'spoken' => 'the Book of Exodus'],
        'Lv' => ['api' => 'Leviticus', 'spoken' => 'the Book of Leviticus'],
        'Nm' => ['api' => 'Numbers', 'spoken' => 'the Book of Numbers'],
        'Dt' => ['api' => 'Deuteronomy', 'spoken' => 'the Book of Deuteronomy'],
        'Jdt' => ['api' => 'Judith', 'spoken' => 'the Book of Judith'],
        'Tb' => ['api' => 'Tobit', 'spoken' => 'the Book of Tobit'],
        '1 Mc' => ['api' => '1 Maccabees', 'spoken' => 'the First Book of Maccabees'],
        '2 Mc' => ['api' => '2 Maccabees', 'spoken' => 'the Second Book of Maccabees'],
        '1 Sm' => ['api' => '1 Samuel', 'spoken' => 'the First Book of Samuel'],
        '2 Sm' => ['api' => '2 Samuel', 'spoken' => 'the Second Book of Samuel'],
        '1 Kgs' => ['api' => '1 Kings', 'spoken' => 'the First Book of Kings'],
        '2 Kgs' => ['api' => '2 Kings', 'spoken' => 'the Second Book of Kings'],
        'Ps' => ['api' => 'Psalms', 'spoken' => 'Psalm'],
        'Prv' => ['api' => 'Proverbs', 'spoken' => 'the Book of Proverbs'],
        'Sg' => ['api' => 'Song of Solomon', 'spoken' => 'the Song of Songs'],
        'Wis' => ['api' => 'Wisdom', 'spoken' => 'the Book of Wisdom'],
        'Sir' => ['api' => 'Sirach', 'spoken' => 'the Book of Sirach'],
        'Is' => ['api' => 'Isaiah', 'spoken' => 'the Book of the Prophet Isaiah'],
        'Jer' => ['api' => 'Jeremiah', 'spoken' => 'the Book of the Prophet Jeremiah'],
        'Bar' => ['api' => 'Baruch', 'spoken' => 'the Book of the Prophet Baruch'],
        'Ez' => ['api' => 'Ezekiel', 'spoken' => 'the Book of the Prophet Ezekiel'],
        'Dn' => ['api' => 'Daniel', 'spoken' => 'the Book of the Prophet Daniel'],
        'Hos' => ['api' => 'Hosea', 'spoken' => 'the Book of the Prophet Hosea'],
        'Jl' => ['api' => 'Joel', 'spoken' => 'the Book of the Prophet Joel'],
        'Mi' => ['api' => 'Micah', 'spoken' => 'the Book of the Prophet Micah'],
        'Zep' => ['api' => 'Zephaniah', 'spoken' => 'the Book of the Prophet Zephaniah'],
        'Zec' => ['api' => 'Zechariah', 'spoken' => 'the Book of the Prophet Zechariah'],
        'Mal' => ['api' => 'Malachi', 'spoken' => 'the Book of the Prophet Malachi'],
        'Mt' => ['api' => 'Matthew', 'spoken' => 'the holy Gospel according to Matthew'],
        'Mk' => ['api' => 'Mark', 'spoken' => 'the holy Gospel according to Mark'],
        'Lk' => ['api' => 'Luke', 'spoken' => 'the holy Gospel according to Luke'],
        'Jn' => ['api' => 'John', 'spoken' => 'the holy Gospel according to John'],
        'Acts' => ['api' => 'Acts', 'spoken' => 'the Acts of the Apostles'],
        'Rom' => ['api' => 'Romans', 'spoken' => 'the Letter of Saint Paul to the Romans'],
        '1 Cor' => ['api' => '1 Corinthians', 'spoken' => 'the First Letter of Saint Paul to the Corinthians'],
        '2 Cor' => ['api' => '2 Corinthians', 'spoken' => 'the Second Letter of Saint Paul to the Corinthians'],
        'Gal' => ['api' => 'Galatians', 'spoken' => 'the Letter of Saint Paul to the Galatians'],
        'Eph' => ['api' => 'Ephesians', 'spoken' => 'the Letter of Saint Paul to the Ephesians'],
        'Phil' => ['api' => 'Philippians', 'spoken' => 'the Letter of Saint Paul to the Philippians'],
        'Col' => ['api' => 'Colossians', 'spoken' => 'the Letter of Saint Paul to the Colossians'],
        '1 Thes' => ['api' => '1 Thessalonians', 'spoken' => 'the First Letter of Saint Paul to the Thessalonians'],
        '2 Thes' => ['api' => '2 Thessalonians', 'spoken' => 'the Second Letter of Saint Paul to the Thessalonians'],
        '1 Tm' => ['api' => '1 Timothy', 'spoken' => 'the First Letter of Saint Paul to Timothy'],
        '2 Tm' => ['api' => '2 Timothy', 'spoken' => 'the Second Letter of Saint Paul to Timothy'],
        'Heb' => ['api' => 'Hebrews', 'spoken' => 'the Letter to the Hebrews'],
        'Jas' => ['api' => 'James', 'spoken' => 'the Letter of Saint James'],
        '1 Pt' => ['api' => '1 Peter', 'spoken' => 'the First Letter of Saint Peter'],
        '2 Pt' => ['api' => '2 Peter', 'spoken' => 'the Second Letter of Saint Peter'],
        '1 Jn' => ['api' => '1 John', 'spoken' => 'the First Letter of Saint John'],
        'Rv' => ['api' => 'Revelation', 'spoken' => 'the Book of Revelation'],
    ];

    /**
     * Supported Bible translations for the Catholic Books & Liturgical Library.
     *
     * @var array<string, string>
     */
    public const BIBLE_VERSIONS = [
        'dra' => 'Douay-Rheims Catholic Bible (73 Books)',
        'kjv' => 'King James Version (KJV)',
        'nkjv' => 'New King James Version (NKJV)',
        'nlt' => 'New Living Translation (NLT)',
        'niv' => 'New International Version (NIV)',
        'esv' => 'English Standard Version (ESV)',
        'web' => 'World English Bible (WEB)',
        'asv' => 'American Standard Version (ASV)',
    ];

    /**
     * Canonical 66-book numbers for Bolls Life API.
     *
     * @var array<string, int>
     */
    private const BOLLS_BOOK_IDS = [
        'Genesis' => 1, 'Exodus' => 2, 'Leviticus' => 3, 'Numbers' => 4, 'Deuteronomy' => 5,
        'Joshua' => 6, 'Judges' => 7, 'Ruth' => 8, '1 Samuel' => 9, '2 Samuel' => 10,
        '1 Kings' => 11, '2 Kings' => 12, '1 Chronicles' => 13, '2 Chronicles' => 14,
        'Ezra' => 15, 'Nehemiah' => 16, 'Esther' => 17, 'Job' => 18, 'Psalms' => 19,
        'Proverbs' => 20, 'Ecclesiastes' => 21, 'Song of Solomon' => 22, 'Isaiah' => 23,
        'Jeremiah' => 24, 'Lamentations' => 25, 'Ezekiel' => 26, 'Daniel' => 27,
        'Hosea' => 28, 'Joel' => 29, 'Amos' => 30, 'Obadiah' => 31, 'Jonah' => 32,
        'Micah' => 33, 'Nahum' => 34, 'Habakkuk' => 35, 'Zephaniah' => 36, 'Haggai' => 37,
        'Zechariah' => 38, 'Malachi' => 39,
        'Matthew' => 40, 'Mark' => 41, 'Luke' => 42, 'John' => 43, 'Acts' => 44,
        'Romans' => 45, '1 Corinthians' => 46, '2 Corinthians' => 47, 'Galatians' => 48,
        'Ephesians' => 49, 'Philippians' => 50, 'Colossians' => 51,
        '1 Thessalonians' => 52, '2 Thessalonians' => 53, '1 Timothy' => 54, '2 Timothy' => 55,
        'Titus' => 56, 'Philemon' => 57, 'Hebrews' => 58, 'James' => 59,
        '1 Peter' => 60, '2 Peter' => 61, '1 John' => 62, '2 John' => 63,
        '3 John' => 64, 'Jude' => 65, 'Revelation' => 66,
    ];

    /**
     * @return array<string, string>
     */
    public static function availableVersions(): array
    {
        return self::BIBLE_VERSIONS;
    }

    /**
     * Fetch an entire Bible chapter (or selected verses / ranges) for the Catholic Bible Browser.
     *
     * @return array{reference: string, text: string, verses: list<array{verse: int, text: string}>, translation: string, translation_label: string}
     */
    public function fetchChapter(string $book, int $chapter, ?string $verses = null, string $translation = 'dra'): array
    {
        $chapter = max(1, min(150, $chapter));
        $translation = strtolower(trim($translation));
        if (! array_key_exists($translation, self::BIBLE_VERSIONS)) {
            $translation = 'dra';
        }

        // Deuterocanonical books are only in the 73-book Catholic Bible (DRA)
        $usedTranslation = $translation;
        if ($usedTranslation !== 'dra' && ! isset(self::BOLLS_BOOK_IDS[$book])) {
            $usedTranslation = 'dra';
        }

        $cleanVerses = trim((string) ($verses ?? ''));
        $chapterCitation = "{$book} {$chapter}";
        $citation = $cleanVerses !== '' ? "{$chapterCitation}:{$cleanVerses}" : $chapterCitation;
        $translationLabel = self::BIBLE_VERSIONS[$usedTranslation];

        $cacheKey = sha1("chapter_v2|{$usedTranslation}|{$chapterCitation}");
        $cachePath = "scripture-cache/{$cacheKey}.json";

        $chapterData = null;
        if (Storage::disk('local')->exists($cachePath)) {
            $cached = json_decode((string) Storage::disk('local')->get($cachePath), true);
            if (is_array($cached) && ! empty($cached['text']) && is_array($cached['verses'] ?? null)) {
                $chapterData = [
                    'reference' => (string) ($cached['reference'] ?? $chapterCitation),
                    'text' => (string) $cached['text'],
                    'verses' => $cached['verses'],
                    'translation' => $usedTranslation,
                    'translation_label' => $translationLabel,
                ];
            }
        }

        if ($chapterData === null) {
            $fetched = $usedTranslation === 'dra'
                ? $this->queryCatholicBibleApiWithVerses($chapterCitation)
                : $this->queryBollsLifeChapter($usedTranslation, $book, $chapter);

            if ($fetched !== null) {
                $chapterData = [
                    'reference' => $chapterCitation,
                    'text' => $fetched['text'],
                    'verses' => $fetched['verses'],
                    'translation' => $usedTranslation,
                    'translation_label' => $translationLabel,
                ];
                Storage::disk('local')->put($cachePath, json_encode($chapterData, JSON_THROW_ON_ERROR));
            }
        }

        if ($chapterData !== null) {
            if ($cleanVerses === '') {
                return $chapterData;
            }

            $selectedNumbers = $this->parseVerseSelection($cleanVerses);
            if ($selectedNumbers !== []) {
                $filtered = array_values(array_filter(
                    $chapterData['verses'],
                    static fn (array $v): bool => in_array((int) $v['verse'], $selectedNumbers, true)
                ));

                if ($filtered !== []) {
                    $joinedText = implode("\n", array_map(
                        static fn (array $v): string => "{$v['verse']} {$v['text']}",
                        $filtered
                    ));

                    return [
                        'reference' => $citation,
                        'text' => $joinedText,
                        'verses' => $filtered,
                        'translation' => $usedTranslation,
                        'translation_label' => $translationLabel,
                    ];
                }
            }

            if ($usedTranslation === 'dra') {
                $direct = $this->queryCatholicBibleApiWithVerses($citation);
                if ($direct !== null) {
                    return [
                        'reference' => $citation,
                        'text' => $direct['text'],
                        'verses' => $direct['verses'],
                        'translation' => $usedTranslation,
                        'translation_label' => $translationLabel,
                    ];
                }
            }
        }

        return [
            'reference' => $citation,
            'text' => "Unable to load {$citation} right now. Please check your internet connection or try another chapter.",
            'verses' => [],
            'translation' => $usedTranslation,
            'translation_label' => $translationLabel,
        ];
    }

    /**
     * @param  array<string, string>  $fallbackReadings
     * @return array<string, array{label: string, citation: string, heading?: string, text: string, spokenText: string}>
     */
    public function resolveForDate(CarbonImmutable $date, array $fallbackReadings = []): array
    {
        $lectionary = $this->fetchCatholicLectionary($date);
        if ($lectionary !== null) {
            return $lectionary;
        }

        return $this->resolveForReadings($fallbackReadings);
    }

    /**
     * @param  array<string, string>  $readings
     * @return array<string, array{label: string, citation: string, heading?: string, text: string, spokenText: string}>
     */
    public function resolveForReadings(array $readings): array
    {
        $labels = [
            'first' => 'First Reading',
            'psalm' => 'Responsorial Psalm',
            'second' => 'Second Reading',
            'gospel' => 'Gospel',
        ];

        $resolved = [];
        foreach ($labels as $key => $label) {
            if (empty($readings[$key])) {
                continue;
            }
            $citation = (string) $readings[$key];
            $passage = $this->fetchCatholicBiblePassage($citation);
            $resolved[$key] = [
                'label' => $label,
                'citation' => $citation,
                'text' => $passage['text'],
                'spokenText' => $this->buildSpokenScript($key, $label, $citation, $passage['text']),
            ];
        }

        return $resolved;
    }

    /**
     * @return array<string, array{label: string, citation: string, heading?: string, text: string, spokenText: string}>|null
     */
    private function fetchCatholicLectionary(CarbonImmutable $date): ?array
    {
        $ymd = $date->format('Ymd');
        $cachePath = "lectionary-cache/{$ymd}.json";
        $data = null;

        if (Storage::disk('local')->exists($cachePath)) {
            $decoded = json_decode((string) Storage::disk('local')->get($cachePath), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        if ($data === null) {
            try {
                $resp = Http::timeout(6)->get("https://universalis.com/{$ymd}/jsonpmass.js");
                if ($resp->successful()) {
                    $raw = trim($resp->body());
                    if (preg_match('/^universalisCallback\((.*)\);?\s*$/s', $raw, $m)) {
                        $decoded = json_decode($m[1], true);
                        if (is_array($decoded) && ! empty($decoded['Mass_R1'])) {
                            $data = $decoded;
                            Storage::disk('local')->put($cachePath, json_encode($data, JSON_THROW_ON_ERROR));
                        }
                    }
                }
            } catch (\Throwable) {
                return null;
            }
        }

        if (! is_array($data)) {
            return null;
        }

        $sections = [
            'first' => ['field' => 'Mass_R1', 'label' => 'First Reading'],
            'psalm' => ['field' => 'Mass_Ps', 'label' => 'Responsorial Psalm'],
            'second' => ['field' => 'Mass_R2', 'label' => 'Second Reading'],
            'acclamation' => ['field' => 'Mass_GA', 'label' => 'Gospel Acclamation'],
            'gospel' => ['field' => 'Mass_G', 'label' => 'Gospel'],
        ];

        $resolved = [];
        foreach ($sections as $key => $meta) {
            $block = $data[$meta['field']] ?? null;
            if (! is_array($block) || empty($block['text'])) {
                continue;
            }

            $citation = $this->cleanHtml((string) ($block['source'] ?? ''));
            $heading = $this->cleanHtml((string) ($block['heading'] ?? ''));
            $body = $this->cleanLectionaryText((string) $block['text']);

            $resolved[$key] = [
                'label' => $meta['label'],
                'citation' => $citation !== '' ? $citation : $meta['label'],
                'heading' => $heading,
                'text' => $body,
                'spokenText' => $this->buildSpokenScript($key, $meta['label'], $citation, $body, $heading),
            ];
        }

        return $resolved !== [] ? $resolved : null;
    }

    /**
     * @return array{reference: string, text: string}
     */
    private function fetchCatholicBiblePassage(string $citation): array
    {
        $cacheKey = sha1('dra|'.$citation);
        $cachePath = "scripture-cache/{$cacheKey}.json";

        if (Storage::disk('local')->exists($cachePath)) {
            $cached = json_decode((string) Storage::disk('local')->get($cachePath), true);
            if (is_array($cached) && ! empty($cached['text'])) {
                return [
                    'reference' => (string) ($cached['reference'] ?? $citation),
                    'text' => (string) $cached['text'],
                ];
            }
        }

        $normalized = $this->normalizeCitation($citation);
        if ($normalized === null) {
            return [
                'reference' => $citation,
                'text' => "Scripture passage: {$citation}.",
            ];
        }

        $parts = array_filter(array_map('trim', explode(';', $normalized)));
        $texts = [];
        $lastBook = '';

        foreach ($parts as $part) {
            if (preg_match('/^([1-3]?\s*[A-Za-z]+(?:\s+[A-Za-z]+)*)\s+(\d.*)$/', $part, $m)) {
                $lastBook = trim($m[1]);
                $query = "{$lastBook} {$m[2]}";
            } elseif ($lastBook !== '') {
                $query = "{$lastBook} {$part}";
            } else {
                $query = $part;
            }

            $segmentText = $this->queryCatholicBibleApi($query);
            if ($segmentText !== null) {
                $texts[] = $segmentText;
            }
        }

        if ($texts !== []) {
            $result = [
                'reference' => $citation,
                'text' => implode("\n\n", $texts),
            ];
            Storage::disk('local')->put($cachePath, json_encode($result, JSON_THROW_ON_ERROR));

            return $result;
        }

        return [
            'reference' => $citation,
            'text' => "Scripture passage: {$citation}.",
        ];
    }

    private function normalizeCitation(string $citation): ?string
    {
        if (str_contains($citation, 'Ordinary Time') || str_contains($citation, 'Lectionary') || str_contains($citation, 'Gospel according') || str_contains($citation, 'Responsorial Psalm')) {
            return null;
        }

        $clean = str_replace(['–', '—'], '-', $citation);
        $clean = (string) preg_replace('/(\d+)[a-z]+/i', '$1', $clean);

        foreach (self::CATHOLIC_BOOKS as $abbr => $info) {
            $clean = (string) preg_replace('/\b'.preg_quote($abbr, '/').'\b/', $info['api'], $clean);
        }

        $clean = (string) preg_replace('/(\d+:\d+-\d+)(?:,\s*[\d-]+)+/', '$1', $clean);

        return trim($clean);
    }

    private function queryCatholicBibleApi(string $query): ?string
    {
        $result = $this->queryCatholicBibleApiWithVerses($query);

        return $result['text'] ?? null;
    }

    /**
     * @return array{text: string, verses: list<array{verse: int, text: string}>}|null
     */
    private function queryCatholicBibleApiWithVerses(string $query): ?array
    {
        // Try Douay-Rheims Catholic Bible (dra) first, then WEB British Edition (webbe)
        foreach (['dra', 'webbe'] as $translation) {
            try {
                $url = 'https://bible-api.com/'.rawurlencode($query).'?translation='.$translation;
                $response = Http::timeout(6)->get($url);
                if (! $response->successful()) {
                    continue;
                }

                $data = $response->json();
                if (! is_array($data) || empty($data['text'])) {
                    continue;
                }

                $verses = [];
                if (is_array($data['verses'] ?? null)) {
                    foreach ($data['verses'] as $v) {
                        if (! is_array($v)) {
                            continue;
                        }
                        $num = (int) ($v['verse'] ?? 0);
                        $vText = trim((string) preg_replace('/\s+/', ' ', (string) ($v['text'] ?? '')));
                        if ($num > 0 && $vText !== '') {
                            $verses[] = [
                                'verse' => $num,
                                'text' => $vText,
                            ];
                        }
                    }
                }

                $plain = $verses !== []
                    ? implode("\n", array_map(static fn (array $v): string => "{$v['verse']} {$v['text']}", $verses))
                    : trim((string) preg_replace('/\s+/', ' ', (string) $data['text']));

                return [
                    'text' => $plain,
                    'verses' => $verses,
                ];
            } catch (\Throwable) {
            }
        }

        return null;
    }

    /**
     * Fetch a chapter with verse numbers from Bolls Life API (KJV, NKJV, NLT, NIV, ESV, WEB, ASV).
     *
     * @return array{text: string, verses: list<array{verse: int, text: string}>}|null
     */
    private function queryBollsLifeChapter(string $translation, string $book, int $chapter): ?array
    {
        $bookId = self::BOLLS_BOOK_IDS[$book] ?? null;
        if ($bookId === null) {
            return null;
        }

        try {
            $slug = strtoupper($translation);
            $url = "https://bolls.life/get-text/{$slug}/{$bookId}/{$chapter}/";
            $response = Http::timeout(8)->get($url);
            if (! $response->successful()) {
                return null;
            }

            $rows = $response->json();
            if (! is_array($rows) || $rows === []) {
                return null;
            }

            $verses = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $num = (int) ($row['verse'] ?? 0);
                $rawText = (string) ($row['text'] ?? '');
                // Remove Strong's <S>...</S> tags and any HTML markup returned by some translations
                $cleanText = preg_replace('/<S>\d+<\/S>/i', '', $rawText) ?? $rawText;
                $cleanText = html_entity_decode(strip_tags($cleanText), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $cleanText = trim((string) preg_replace('/\s+/', ' ', $cleanText));

                if ($num > 0 && $cleanText !== '') {
                    $verses[] = [
                        'verse' => $num,
                        'text' => $cleanText,
                    ];
                }
            }

            if ($verses === []) {
                return null;
            }

            return [
                'text' => implode("\n", array_map(static fn (array $v): string => "{$v['verse']} {$v['text']}", $verses)),
                'verses' => $verses,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Parse verse selections like "1-12", "1,3,5-8", or "16".
     *
     * @return list<int>
     */
    private function parseVerseSelection(string $selection): array
    {
        $clean = str_replace(['–', '—', ';'], ['-', '-', ','], $selection);
        $numbers = [];

        foreach (explode(',', $clean) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $part, $m)) {
                $start = max(1, (int) $m[1]);
                $end = min(200, (int) $m[2]);
                if ($end >= $start) {
                    for ($i = $start; $i <= $end; $i++) {
                        $numbers[] = $i;
                    }
                }
            } elseif (preg_match('/^\d+$/', $part)) {
                $num = (int) $part;
                if ($num >= 1 && $num <= 200) {
                    $numbers[] = $num;
                }
            }
        }

        return array_values(array_unique($numbers));
    }

    private function cleanHtml(string $html): string
    {
        $decoded = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $decoded));
    }

    private function cleanLectionaryText(string $html): string
    {
        $withBreaks = (string) preg_replace('/<\/(p|div|tr|li|br)\s*>/i', "\n", $html);
        $withBreaks = str_ireplace(['<br>', '<br/>', '<br />'], "\n", $withBreaks);
        $decoded = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_values(array_filter(array_map(
            static fn (string $line): string => trim((string) preg_replace('/[ \t]+/', ' ', $line)),
            explode("\n", $decoded)
        ), static fn (string $line): bool => $line !== ''));

        return implode("\n\n", $lines);
    }

    private function buildSpokenScript(string $key, string $label, string $citation, string $body, string $heading = ''): string
    {
        $spokenCitation = $this->pronounceCitation($citation);
        $intro = match ($key) {
            'first', 'second' => $spokenCitation !== ''
                ? "{$label}. A reading from {$spokenCitation}."
                : "{$label}.",
            'psalm' => $spokenCitation !== ''
                ? "Responsorial Psalm, {$spokenCitation}."
                : 'Responsorial Psalm.',
            'acclamation' => 'Gospel Acclamation.',
            'gospel' => $spokenCitation !== ''
                ? "A reading from {$spokenCitation}."
                : 'The Holy Gospel.',
            default => $label.'.',
        };

        // Replace liturgical symbols like "R." or "℟." so neural voices speak "Response:" naturally
        $spokenBody = str_replace(['℟.', 'R.', '℣.', 'V.'], ['Response:', 'Response:', '', ''], $body);
        $spokenBody = (string) preg_replace('/\b([A-Za-z0-9]+)\s*:\s*(\d+)/', '$1 chapter $2', $spokenBody);

        $outro = match ($key) {
            'first', 'second' => ' The word of the Lord.',
            'gospel' => ' The Gospel of the Lord.',
            default => '',
        };

        $headingPart = $heading !== '' && $key !== 'psalm' && $key !== 'acclamation' ? " {$heading}." : '';

        return trim("{$intro}{$headingPart} {$spokenBody}{$outro}");
    }

    private function pronounceCitation(string $citation): string
    {
        $clean = str_replace(['–', '—'], ' to ', trim($citation));
        $clean = (string) preg_replace('/(\d+)[a-z]+/i', '$1', $clean);

        foreach (self::CATHOLIC_BOOKS as $abbr => $info) {
            $clean = (string) preg_replace('/\b'.preg_quote($abbr, '/').'\b/', $info['spoken'], $clean);
        }

        // Convert "chapter:verse" to "chapter X, verse(s) Y"
        $clean = (string) preg_replace('/(\d+):(\d+)\s+to\s+(\d+)/', 'chapter $1, verses $2 to $3', $clean);
        $clean = (string) preg_replace('/(\d+):(\d+)/', 'chapter $1, verse $2', $clean);
        $clean = str_replace(';', ', and ', $clean);

        return trim((string) preg_replace('/\s+/', ' ', $clean));
    }
}
