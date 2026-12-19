<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Events\Services\LiturgicalCalendarService;
use App\Support\Liturgical\CatholicBooksCatalog;
use App\Support\Liturgical\ScriptureTextService;
use App\Support\Shared\Models\SystemSetting;
use App\Support\Shared\PublicStorage;
use App\Support\Shared\SystemSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PublicBooksController extends Controller
{
    public function __construct(
        private readonly LiturgicalCalendarService $liturgicalService,
        private readonly ScriptureTextService $scriptureService,
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(Request $request): View
    {
        $now = CarbonImmutable::now('Africa/Accra');
        $year = max(1970, min(2100, (int) $request->integer('year', $now->year)));
        $month = max(1, min(12, (int) $request->integer('month', $now->month)));

        $ordoDays = $this->liturgicalService->forMonth($year, $month);
        $initialBook = $request->string('book')->trim()->toString() ?: 'Genesis';
        $initialChapter = max(1, (int) $request->integer('chapter', 1));
        $initialVerses = $request->string('verses')->trim()->toString() ?: null;
        $initialTranslation = strtolower($request->string('translation')->trim()->toString() ?: (string) config('pyc.liturgical.default_bible_translation', 'dra'));
        $initialChapterData = $this->scriptureService->fetchChapter($initialBook, $initialChapter, $initialVerses, $initialTranslation);

        return view('books', [
            'bibleGroups' => CatholicBooksCatalog::bibleBooks(),
            'bibleVersions' => ScriptureTextService::availableVersions(),
            'missalOrder' => CatholicBooksCatalog::romanMissalOrder(),
            'girmGuide' => CatholicBooksCatalog::girmGuide(),
            'ordoYear' => $year,
            'ordoMonth' => $month,
            'ordoMonthLabel' => CarbonImmutable::create($year, $month, 1)->format('F Y'),
            'ordoDays' => $ordoDays,
            'initialBook' => $initialBook,
            'initialChapter' => $initialChapter,
            'initialTranslation' => $initialChapterData['translation'],
            'initialChapterData' => $initialChapterData,
            'uploadedBooks' => $this->uploadedBooks(),
            'officialSources' => CatholicBooksCatalog::officialSources(),
            'hymns' => CatholicBooksCatalog::allHymns($this->settingService),
            'customHymns' => CatholicBooksCatalog::customHymns($this->settingService),
            'canManageHymns' => $request->user()?->isExecutiveOfficer() ?? false,
            'bibleReaderVoice' => (string) ($this->settingService->get('rosary.default_bible_voice') ?: 'neural:ryan'),
        ]);
    }

    public function bibleChapter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book' => ['required', 'string', 'max:60'],
            'chapter' => ['required', 'integer', 'min:1', 'max:150'],
            'verses' => ['nullable', 'string', 'max:80'],
            'translation' => ['nullable', 'string', 'in:dra,kjv,nkjv,nlt,niv,esv,web,asv'],
        ]);

        $data = $this->scriptureService->fetchChapter(
            $validated['book'],
            (int) $validated['chapter'],
            $validated['verses'] ?? null,
            $validated['translation'] ?? 'dra',
        );

        return response()->json($data);
    }

    public function storeBook(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:GIRM,Ordo,Roman Missal,Catholic Bible,Catechism,Hymnal & Youth'],
            'description' => ['nullable', 'string', 'max:300'],
            'book_file' => ['required', 'file', 'mimes:pdf,epub', 'max:25600'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('book_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $id = (string) Str::uuid();
        $path = "catholic-books/{$id}.{$ext}";

        PublicStorage::disk()->putFileAs('catholic-books', $file, "{$id}.{$ext}");

        $books = $this->uploadedBooks();
        $books[$id] = [
            'id' => $id,
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'description' => trim((string) ($validated['description'] ?? '')),
            'path' => $path,
            'size_kb' => (int) ceil(($file->getSize() ?: 0) / 1024),
            'uploaded_at' => now()->toIso8601String(),
        ];

        $this->settingService->set(
            key: 'library.catholic_books',
            value: json_encode($books, JSON_THROW_ON_ERROR),
            group: 'library',
            type: 'json',
            isPublic: true,
            actor: $actor,
        );

        return redirect()
            ->route('books')
            ->with('status', "Added [{$validated['title']}] to the Catholic Books Library.");
    }

    public function updateBook(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'book_id' => ['required', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'in:GIRM,Ordo,Missal,Bible,Catechism,Hymnal,Other'],
            'description' => ['nullable', 'string', 'max:400'],
            'book_file' => ['nullable', 'file', 'mimes:pdf,txt,epub', 'max:25600'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $books = $this->uploadedBooks();
        $id = $validated['book_id'];

        if (! isset($books[$id])) {
            return redirect()->route('books')->withErrors(['book_id' => 'Book entry not found.']);
        }

        if ($request->hasFile('book_file')) {
            if (! empty($books[$id]['path'])) {
                PublicStorage::disk()->delete($books[$id]['path']);
            }
            /** @var UploadedFile $file */
            $file = $request->file('book_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
            $path = "catholic-books/{$id}.{$ext}";
            PublicStorage::disk()->putFileAs('catholic-books', $file, "{$id}.{$ext}");
            $books[$id]['path'] = $path;
            $books[$id]['size_kb'] = (int) ceil(($file->getSize() ?: 0) / 1024);
        }

        $books[$id]['title'] = trim($validated['title']);
        $books[$id]['category'] = $validated['category'];
        $books[$id]['description'] = trim((string) ($validated['description'] ?? ''));
        $books[$id]['updated_at'] = now()->toIso8601String();

        $this->settingService->set(
            key: 'library.catholic_books',
            value: json_encode($books, JSON_THROW_ON_ERROR),
            group: 'library',
            type: 'json',
            isPublic: true,
            actor: $actor,
        );

        return redirect()
            ->route('books')
            ->with('status', "Updated [{$validated['title']}] in the Catholic Books Library.");
    }

    public function destroyBook(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'book_id' => ['required', 'string', 'max:64'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $books = $this->uploadedBooks();
        $id = $validated['book_id'];

        if (isset($books[$id])) {
            if (! empty($books[$id]['path'])) {
                PublicStorage::disk()->delete($books[$id]['path']);
            }
            unset($books[$id]);

            $this->settingService->set(
                key: 'library.catholic_books',
                value: json_encode($books, JSON_THROW_ON_ERROR),
                group: 'library',
                type: 'json',
                isPublic: true,
                actor: $actor,
            );
        }

        return redirect()
            ->route('books')
            ->with('status', 'Removed book from the Catholic Books Library.');
    }

    public function storeHymn(Request $request): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $validated = $request->validate([
            'number' => ['nullable', 'string', 'max:32'],
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'lyrics' => ['required', 'string', 'max:6000'],
        ]);

        $hymns = CatholicBooksCatalog::customHymns($this->settingService);
        array_unshift($hymns, [
            'id' => 'hymn_'.Str::random(8),
            'number' => trim((string) ($validated['number'] ?? '')) ?: 'NCH',
            'title' => trim($validated['title']),
            'category' => trim($validated['category']),
            'lyrics' => trim($validated['lyrics']),
            'custom' => true,
        ]);

        $this->settingService->set(
            key: CatholicBooksCatalog::CUSTOM_HYMNS_SETTING_KEY,
            value: json_encode(array_values($hymns), JSON_THROW_ON_ERROR),
            group: 'liturgical',
            type: 'json',
            description: 'Custom parish & New Catholic Hymnal entries.',
            isPublic: true,
            actor: $actor,
        );

        return redirect()
            ->route('books', ['tab' => 'hymnal'])
            ->with('status', "Added hymn \"{$validated['title']}\" to the Catholic Hymnal.");
    }

    public function destroyHymn(Request $request, string $id): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $hymns = array_values(array_filter(
            CatholicBooksCatalog::customHymns($this->settingService),
            static fn (array $h): bool => $h['id'] !== $id
        ));

        $this->settingService->set(
            key: CatholicBooksCatalog::CUSTOM_HYMNS_SETTING_KEY,
            value: json_encode($hymns, JSON_THROW_ON_ERROR),
            group: 'liturgical',
            type: 'json',
            description: 'Custom parish & New Catholic Hymnal entries.',
            isPublic: true,
            actor: $actor,
        );

        return redirect()
            ->route('books', ['tab' => 'hymnal'])
            ->with('status', 'Removed custom hymn from Catholic Hymnal.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function uploadedBooks(): array
    {
        $raw = (string) ($this->settingService->get('library.catholic_books') ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
