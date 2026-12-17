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
     * Fetch an entire Bible chapter (or verse range) for the Catholic Bible Browser.
     *
     * @return array{reference: string, text: string}
     */
    public function fetchChapter(string $book, int $chapter, ?string $verses = null): array
    {
        $chapter = max(1, min(150, $chapter));
        $citation = trim($verses ?? '') !== ''
            ? "{$book} {$chapter}:".trim((string) $verses)
            : "{$book} {$chapter}";

        $cacheKey = sha1('chapter|dra|'.$citation);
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

        $text = $this->queryCatholicBibleApi($citation);
        if ($text !== null) {
            $result = ['reference' => $citation, 'text' => $text];
            Storage::disk('local')->put($cachePath, json_encode($result, JSON_THROW_ON_ERROR));

            return $result;
        }

        return [
            'reference' => $citation,
            'text' => "Unable to load {$citation} right now. Please check your internet connection or try another chapter.",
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
        // Try Douay-Rheims Catholic Bible (dra) first, then WEB British Edition (webbe)
        foreach (['dra', 'webbe'] as $translation) {
            try {
                $url = 'https://bible-api.com/'.rawurlencode($query).'?translation='.$translation;
                $response = Http::timeout(6)->get($url);
                if (! $response->successful()) {
                    continue;
                }

                $data = $response->json();
                if (is_array($data) && ! empty($data['text'])) {
                    return trim((string) preg_replace('/\s+/', ' ', (string) $data['text']));
                }
            } catch (\Throwable) {
            }
        }

        return null;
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
