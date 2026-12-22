<?php

namespace App\Livewire\Song;

use App\Enums\Language;
use App\Enums\MediaCollection;
use App\Exceptions\LyricsImportException;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricLine;
use App\Services\ContributionService;
use App\Services\SongLyricsImporter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Js;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'artist', 'original_lyrics', 'copyright'],
        'artists' => ['artists'],
        'synced_lyrics' => ['synced_lyrics'],
        'links' => ['slug'],
        'services' => ['am_id', 'amazon_id', 'deezer_id', 'mal_id', 'spotify_id', 'youtube_id'],
        'images' => ['media.artwork'],
    ];

    /**
     * The fields holding lists of rows.
     *
     * @var string[]
     */
    const array ROW_FIELDS = ['artists'];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Artwork];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.artwork'];

    /**
     * The fields holding uploaded synced lyrics.
     *
     * @var string[]
     */
    const array LYRICS_FIELDS = ['synced_lyrics'];

    /**
     * The most languages of synced lyrics uploaded at a time.
     *
     * @var int
     */
    const int LYRICS_UPLOAD_LIMIT = 5;

    /**
     * The lyrics file being picked.
     *
     * @var TemporaryUploadedFile|null $newLyricsFile
     */
    public ?TemporaryUploadedFile $newLyricsFile = null;

    /**
     * The language code of the next lyrics file, or empty to read it from the file.
     *
     * @var string $lyricsLanguage
     */
    public string $lyricsLanguage = '';

    /**
     * The uploaded lyrics files keyed by their language.
     *
     * @var TemporaryUploadedFile[] $lyricsUploads
     */
    #[Locked]
    public array $lyricsUploads = [];

    /**
     * The picked language and summary of each uploaded lyrics file.
     *
     * @var array $lyricsUploadDetails
     */
    #[Locked]
    public array $lyricsUploadDetails = [];

    /**
     * The IDs of the shown lyrics being removed.
     *
     * @var array $lyricsRemovals
     */
    #[Locked]
    public array $lyricsRemovals = [];

    /**
     * The lyrics in the preview, as an ID or the language of an upload.
     *
     * @var string|null $lyricsPreview
     */
    #[Locked]
    public ?string $lyricsPreview = null;

    /**
     * Whether the lyrics preview is open.
     *
     * @var bool $isPreviewingLyrics
     */
    public bool $isPreviewingLyrics = false;

    /**
     * The fields holding the entry's own names.
     *
     * @var string[]
     */
    const array NAME_FIELDS = ['original_title', 'artist'];

    /**
     * The fields holding long text.
     *
     * @var string[]
     */
    const array LONG_TEXT_FIELDS = ['original_lyrics'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'am_id' => 'music.apple.com/song/',
        'deezer_id' => 'deezer.com/track/',
        'spotify_id' => 'open.spotify.com/track/',
        'youtube_id' => 'youtube.com/watch?v=',
    ];

    /**
     * Prepare the component.
     *
     * @param Song $song
     *
     * @return void
     */
    public function mount(Song $song): void
    {
        $this->mountEntry($song);
    }

    /**
     * The names of the sections.
     *
     * @return array
     */
    #[Computed]
    public function sectionNames(): array
    {
        return [
            'general' => __('General'),
        ] + ($this->entry->exists ? [
            'artists' => __('Artists'),
            'synced_lyrics' => __('Synced Lyrics'),
        ] : []) + [
            'links' => __('Links'),
            'services' => __('Other Services'),
        ] + ($this->entry->exists ? [
            'images' => __('Images'),
        ] : []);
    }

    /**
     * The choices of each field picked from a list.
     *
     * @return array
     */
    #[Computed]
    public function options(): array
    {
        return [];
    }

    /**
     * The heading of the long text fields.
     *
     * @return string
     */
    public function longTextHeading(): string
    {
        return __('Lyrics');
    }

    /**
     * The heading of the translated name and text.
     *
     * @return string
     */
    public function translationsHeading(): string
    {
        return __('Title & Lyrics');
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('songs.index'))->after('://') . '/';
    }

    /**
     * The address of the song's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('songs.details', $this->entry->refresh());
    }

    /**
     * The song's shown synced lyrics with their line counts.
     *
     * @return EloquentCollection
     */
    #[Computed]
    public function currentLyrics(): EloquentCollection
    {
        if (!$this->entry->exists) {
            return new EloquentCollection();
        }

        return SongLyric::where('song_id', '=', $this->entry->id)
            ->where('status', '=', 'approved')
            ->withCount(['lines' => fn ($query) => $query->where('kind', '=', 'original')])
            ->orderBy('id')
            ->get();
    }

    /**
     * The names of the languages synced lyrics can be in.
     *
     * @return array
     */
    #[Computed]
    public function lyricsLanguages(): array
    {
        return Language::namesByCode();
    }

    /**
     * The IDs of the shown lyrics an upload replaces.
     *
     * @return int[]
     */
    #[Computed]
    public function replacedLyricIDs(): array
    {
        return $this->currentLyrics
            ->filter(fn (SongLyric $lyric) => $this->uploadReplacing($lyric) !== null)
            ->pluck('id')
            ->all();
    }

    /**
     * The start time and text of each line in the lyrics preview.
     *
     * @return array
     */
    #[Computed]
    public function lyricsPreviewLines(): array
    {
        if ($this->lyricsPreview === null) {
            return [];
        }

        if (isset($this->lyricsUploads[$this->lyricsPreview])) {
            try {
                $lyrics = app(SongLyricsImporter::class)->parse((string) $this->lyricsUploads[$this->lyricsPreview]->get(), $this->lyricsUploadDetails[$this->lyricsPreview]['pickedLanguage'] ?? null);
            } catch (LyricsImportException) {
                return [];
            }

            return array_values(array_map(
                fn (array $line) => ['beginMs' => $line['begin_ms'], 'text' => $line['text']],
                array_filter($lyrics['lines'], fn (array $line) => $line['kind'] === 'original')
            ));
        }

        if (!$this->currentLyrics->contains('id', (int) $this->lyricsPreview)) {
            return [];
        }

        return SongLyricLine::where('song_lyric_id', '=', (int) $this->lyricsPreview)
            ->where('kind', '=', 'original')
            ->orderBy('position')
            ->get(['begin_ms', 'text'])
            ->map(fn (SongLyricLine $line) => ['beginMs' => $line->begin_ms, 'text' => $line->text])
            ->all();
    }

    /**
     * Check a picked lyrics file and add it to the uploads.
     *
     * @param mixed $value
     *
     * @return void
     */
    public function updatedNewLyricsFile(mixed $value): void
    {
        $this->newLyricsFile = null;

        if (!$value instanceof TemporaryUploadedFile || !$this->entry->exists) {
            return;
        }

        $this->resetErrorBag('values.synced_lyrics');
        $validator = Validator::make(['file' => $value, 'language' => $this->lyricsLanguage], [
            'file' => ['required', 'file', 'max:' . SongLyricsImporter::MAX_FILE_SIZE, 'extensions:ttml,xml'],
            'language' => ['nullable', 'string', Rule::in(array_keys($this->lyricsLanguages))],
        ], [], ['file' => __('lyrics file'), 'language' => __('language')]);

        if ($validator->fails()) {
            $this->addError('values.synced_lyrics', $validator->errors()->first());
            $value->delete();
            return;
        }

        try {
            $lyrics = app(SongLyricsImporter::class)->parse((string) $value->get(), $this->lyricsLanguage ?: null);
        } catch (LyricsImportException $exception) {
            $this->addError('values.synced_lyrics', $exception->getMessage());
            $value->delete();
            return;
        }

        $language = $lyrics['language'];

        if (!isset($this->lyricsUploads[$language]) && count($this->lyricsUploads) >= self::LYRICS_UPLOAD_LIMIT) {
            $this->addError('values.synced_lyrics', __('You can upload lyrics in up to :count languages at a time.', ['count' => self::LYRICS_UPLOAD_LIMIT]));
            $value->delete();
            return;
        }

        ($this->lyricsUploads[$language] ?? null)?->delete();
        $this->lyricsUploads[$language] = $value;
        $this->lyricsUploadDetails[$language] = [
            'pickedLanguage' => $this->lyricsLanguage ?: null,
            'summary' => SongLyric::summaryOf($language, $lyrics['timing'], 'user', count(array_filter($lyrics['lines'], fn (array $line) => $line['kind'] === 'original'))),
        ];
        unset($this->replacedLyricIDs);
        $this->refreshSummary();
    }

    /**
     * Drop an uploaded lyrics file before it's submitted.
     *
     * @param string $language
     *
     * @return void
     */
    public function removeLyricsUpload(string $language): void
    {
        ($this->lyricsUploads[$language] ?? null)?->delete();
        unset($this->lyricsUploads[$language], $this->lyricsUploadDetails[$language], $this->replacedLyricIDs);
        $this->resetErrorBag('values.synced_lyrics');
        $this->closeLyricsPreviewOf($language);
        $this->closeReviewIfUnchanged();
        $this->refreshSummary();
    }

    /**
     * Remove shown lyrics from the song.
     *
     * @param int $lyricID
     *
     * @return void
     */
    public function removeLyrics(int $lyricID): void
    {
        if ($this->currentLyrics->contains('id', $lyricID)) {
            $this->lyricsRemovals[$lyricID] = true;
            $this->refreshSummary();
        }
    }

    /**
     * Keep shown lyrics that were removed.
     *
     * @param int $lyricID
     *
     * @return void
     */
    public function keepLyrics(int $lyricID): void
    {
        unset($this->lyricsRemovals[$lyricID]);
        $this->closeReviewIfUnchanged();
        $this->refreshSummary();
    }

    /**
     * Open the preview of shown lyrics or of an upload.
     *
     * @param string $lyrics The ID of shown lyrics or the language of an upload.
     *
     * @return void
     */
    public function previewLyrics(string $lyrics): void
    {
        if (!isset($this->lyricsUploads[$lyrics]) && !$this->currentLyrics->contains('id', (int) $lyrics)) {
            return;
        }

        $this->lyricsPreview = $lyrics;
        $this->isPreviewingLyrics = true;
        unset($this->lyricsPreviewLines);
    }

    /**
     * The summary of shown lyrics as people read it.
     *
     * @param SongLyric $lyric
     *
     * @return string
     */
    public function lyricsSummary(SongLyric $lyric): string
    {
        return SongLyric::summaryOf($lyric->language, $lyric->timing, $lyric->source, (int) $lyric->lines_count);
    }

    /**
     * The language of the upload replacing the shown lyrics.
     *
     * @param SongLyric $lyric
     *
     * @return string|null
     */
    public function uploadReplacing(SongLyric $lyric): ?string
    {
        $primaryLanguage = fn (string $language) => strtolower(explode('-', $language)[0]);

        foreach (array_keys($this->lyricsUploads) as $language) {
            if ($primaryLanguage($language) === $primaryLanguage($lyric->language)) {
                return $language;
            }
        }

        return null;
    }

    /**
     * The changed synced lyrics with the entries seen and the entries they're getting.
     *
     * @param array $stagedRecords The lyrics staged on the song.
     * @param bool  $isStaging
     *
     * @return array
     * @throws ValidationException
     */
    protected function lyricsChangedValues(array &$stagedRecords = [], bool $isStaging = false): array
    {
        $removedIDs = array_values(array_unique([...array_map('intval', array_keys($this->lyricsRemovals)), ...$this->replacedLyricIDs]));
        $seenEntries = array_map(fn (int $lyricID) => ['song_lyric_id' => $lyricID], $removedIDs);
        $newEntries = [];
        $importer = app(SongLyricsImporter::class);

        foreach ($this->lyricsUploads as $language => $upload) {
            if (!$isStaging) {
                $newEntries[] = ['song_lyric_id' => 'upload:' . $language];
                continue;
            }

            try {
                $lyrics = $importer->parse((string) $upload->get(), $this->lyricsUploadDetails[$language]['pickedLanguage'] ?? null);
            } catch (LyricsImportException $exception) {
                throw ValidationException::withMessages(['synced_lyrics' => $exception->getMessage()]);
            }

            $lyric = $importer->stage($this->entry, $lyrics, auth()->user());
            $stagedRecords[] = $lyric;
            $newEntries[] = ['song_lyric_id' => $lyric->id];
        }

        return empty($seenEntries) && empty($newEntries) ? [] : ['synced_lyrics' => [$seenEntries ?: null, $newEntries ?: null]];
    }

    /**
     * Each synced lyrics change as the review lists it.
     *
     * @param ContributionService $contributionService
     * @param EloquentCollection  $contributorLocks
     *
     * @return array
     */
    protected function lyricsReviewChanges(ContributionService $contributionService, EloquentCollection $contributorLocks): array
    {
        $user = auth()->user();
        $field = $this->entry::contributionField('synced_lyrics');
        $goesLive = $user !== null && $contributionService->goesLive('synced_lyrics', $field->risk, $user, $contributorLocks);
        $reviewChange = fn (string $id, string $label, ?string $oldValue, ?string $newValue, string $undoCall) => [
            'id' => 'synced_lyrics-' . $id,
            'key' => 'synced_lyrics',
            'entry' => $id,
            'label' => $label,
            'textDiff' => null,
            'oldValue' => $oldValue,
            'newValue' => $newValue,
            'oldImages' => [],
            'newImages' => [],
            'undoCall' => $undoCall,
            'isRemoval' => $newValue === null,
            'goesLive' => $goesLive,
            'risk' => $field->risk,
        ];
        $reviewChanges = [];

        foreach ($this->currentLyrics as $lyric) {
            $replacingLanguage = $this->uploadReplacing($lyric);

            if ($replacingLanguage === null && !isset($this->lyricsRemovals[$lyric->id])) {
                continue;
            }

            $undoCall = $replacingLanguage !== null
                ? 'removeLyricsUpload(' . Js::from($replacingLanguage) . ')'
                : 'keepLyrics(' . $lyric->id . ')';
            $reviewChanges[] = $reviewChange('removed-' . $lyric->id, __('Removed from :x', ['x' => $field->name]), $this->lyricsSummary($lyric), null, $undoCall);
        }

        foreach ($this->lyricsUploadDetails as $language => $details) {
            $reviewChanges[] = $reviewChange('upload-' . $language, __('Added to :x', ['x' => $field->name]), null, $details['summary'], 'removeLyricsUpload(' . Js::from($language) . ')');
        }

        return $reviewChanges;
    }

    /**
     * Drop the synced lyrics changes and their uploads.
     *
     * @return void
     */
    protected function forgetLyricsChanges(): void
    {
        foreach ($this->lyricsUploads as $upload) {
            $upload?->delete();
        }

        $this->lyricsUploads = [];
        $this->lyricsUploadDetails = [];
        $this->lyricsRemovals = [];
        $this->lyricsPreview = null;
        $this->isPreviewingLyrics = false;
        unset($this->replacedLyricIDs);
        $this->resetErrorBag('values.synced_lyrics');
    }

    /**
     * The synced lyrics changes kept in the draft.
     *
     * @return array
     */
    protected function lyricsDraft(): array
    {
        return [
            'lyricsUploads' => array_map(fn (TemporaryUploadedFile $upload) => $upload->getFilename(), $this->lyricsUploads),
            'lyricsUploadDetails' => $this->lyricsUploadDetails,
            'lyricsRemovals' => $this->lyricsRemovals,
        ];
    }

    /**
     * Put back the synced lyrics changes kept in the draft.
     *
     * @param array $draft
     *
     * @return void
     */
    protected function restoreLyricsDraft(array $draft): void
    {
        foreach ((array) ($draft['lyricsUploads'] ?? []) as $language => $fileName) {
            $upload = TemporaryUploadedFile::createFromLivewire($fileName);

            if ($upload->exists() && isset($draft['lyricsUploadDetails'][$language])) {
                $this->lyricsUploads[$language] = $upload;
                $this->lyricsUploadDetails[$language] = $draft['lyricsUploadDetails'][$language];
            }
        }

        $this->lyricsRemovals = array_filter((array) ($draft['lyricsRemovals'] ?? []));
    }

    /**
     * Close the lyrics preview when it shows the upload.
     *
     * @param string $language
     *
     * @return void
     */
    private function closeLyricsPreviewOf(string $language): void
    {
        if ($this->lyricsPreview === $language) {
            $this->lyricsPreview = null;
            $this->isPreviewingLyrics = false;
        }
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.profile-form', [
            'entry' => $this->entry,
        ]);
    }
}
