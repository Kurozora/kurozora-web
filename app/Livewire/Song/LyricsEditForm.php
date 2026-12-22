<?php

namespace App\Livewire\Song;

use App\Enums\ChangeOperation;
use App\Exceptions\LyricsImportException;
use App\Http\Controllers\Web\SongLyricsController;
use App\Models\ContributionChange;
use App\Models\MediaArtist;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricDraft;
use App\Services\AppleMusicService;
use App\Services\ContributionService;
use App\Services\SongLyricsImporter;
use App\Support\SongLyricsDocument;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class LyricsEditForm extends EditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'synced_lyrics' => ['synced_lyrics'],
        'services' => ['am_id'],
    ];

    /**
     * The fields holding lists of rows.
     *
     * @var string[]
     */
    const array ROW_FIELDS = [];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = [];

    /**
     * Whether reviewed lyrics wait to be sent.
     *
     * @var bool $hasLyrics
     */
    #[Locked]
    public bool $hasLyrics = false;

    /**
     * The language of the reviewed lyrics.
     *
     * @var string|null $reviewedLanguage
     */
    #[Locked]
    public ?string $reviewedLanguage = null;

    /**
     * The summary of the reviewed lyrics.
     *
     * @var string|null $reviewedSummary
     */
    #[Locked]
    public ?string $reviewedSummary = null;

    /**
     * The names of the sections.
     *
     * @return array
     */
    #[Computed]
    public function sectionNames(): array
    {
        return [
            'synced_lyrics' => __('Synced Lyrics'),
            'services' => __('Other Services'),
        ];
    }

    /**
     * The names of the song parts a line can belong to.
     *
     * @return array
     */
    #[Computed]
    public function songParts(): array
    {
        return [
            'Intro' => __('Intro'),
            'Verse' => __('Verse'),
            'PreChorus' => __('Pre-Chorus'),
            'Chorus' => __('Chorus'),
            'Bridge' => __('Bridge'),
            'Hook' => __('Hook'),
            'Outro' => __('Outro'),
        ];
    }

    /**
     * The names of the kinds of singers.
     *
     * @return array
     */
    #[Computed]
    public function agentTypes(): array
    {
        return [
            'person' => __('Person'),
            'character' => __('Character'),
            'group' => __('Group'),
            'organization' => __('Organization'),
            'other' => __('Other'),
        ];
    }

    /**
     * The plain lyrics of the song that can be synced.
     *
     * @return array
     */
    #[Computed]
    public function plainLyrics(): array
    {
        $plainLyrics = filled($this->entry->original_lyrics) ? ['original' => __('Lyrics')] : [];

        foreach ($this->entry->translations as $translation) {
            if (filled($translation->lyrics)) {
                $plainLyrics['translation:' . $translation->locale] = __('Lyrics in :x', ['x' => $this->languages[$translation->locale] ?? $translation->locale]);
            }
        }

        return $plainLyrics;
    }

    /**
     * Returns the shown lyrics in the language as a document for the editor.
     *
     * @param string $language
     *
     * @return array
     */
    public function lyricsDocument(string $language): array
    {
        $lyric = $this->currentLyrics->firstWhere('language', $language);

        if (!$lyric instanceof SongLyric) {
            return ['document' => null];
        }

        return ['document' => SongLyricsDocument::withArtistPositions(SongLyricsDocument::fromLyrics(SongLyricsDocument::lyricsOf($lyric)), $this->entry)];
    }

    /**
     * The song's artists a singer can be.
     *
     * @return array Each artist's name and kind of singer.
     */
    #[Computed]
    public function artistChoices(): array
    {
        return $this->entry->artists()
            ->with(['character.translation', 'person'])
            ->get()
            ->map(fn (MediaArtist $artist) => [
                'label' => Song::artistCredit($artist->character?->name, $artist->person?->full_name),
                'type' => $artist->character === null ? 'person' : 'character',
                'name' => $artist->character?->name ?? $artist->person?->full_name,
            ])
            ->all();
    }

    /**
     * Returns the lyrics a change adds as a document the editor shows without editing.
     *
     * @param int $changeID
     *
     * @return array
     */
    public function suggestedLyricsDocument(int $changeID): array
    {
        $user = auth()->user();
        $change = ContributionChange::with('contribution')->find($changeID);
        $isLyricsAddition = $change?->field === 'synced_lyrics' && $change->operation->is(ChangeOperation::Add);
        $isThisSong = $change?->model_type === $this->entry->getMorphClass() && (int) $change->model_id === (int) $this->entry->getKey();
        $canSee = $user !== null && ($user->can('edit-catalog') || $user->can('review-contributions') || $change?->contribution?->user_id === $user->id);

        if (!$isLyricsAddition || !$isThisSong || !$canSee) {
            return ['document' => null];
        }

        $lyric = SongLyric::withTrashed()
            ->where('song_id', '=', $this->entry->getKey())
            ->find((int) ($change->new_value['song_lyric_id'] ?? 0));

        return ['document' => $lyric === null ? null : SongLyricsDocument::withArtistPositions(SongLyricsDocument::fromLyrics(SongLyricsDocument::lyricsOf($lyric)), $this->entry)];
    }

    /**
     * Returns the plain lyrics with the key and their language.
     *
     * @param string $key
     *
     * @return array
     */
    public function plainLyricsText(string $key): array
    {
        if (!array_key_exists($key, $this->plainLyrics)) {
            return ['text' => null, 'language' => null];
        }

        if ($key === 'original') {
            return ['text' => (string) $this->entry->original_lyrics, 'language' => null];
        }

        $locale = Str::after($key, 'translation:');

        return [
            'text' => (string) $this->entry->translations->firstWhere('locale', $locale)?->lyrics,
            'language' => $locale,
        ];
    }

    /**
     * Read a picked lyrics file and hand its lyrics to the editor.
     *
     * @param mixed $value
     *
     * @return void
     */
    public function updatedNewLyricsFile(mixed $value): void
    {
        $this->newLyricsFile = null;

        if (!$value instanceof TemporaryUploadedFile) {
            return;
        }

        $validator = Validator::make(['file' => $value, 'language' => $this->lyricsLanguage], [
            'file' => ['required', 'file', 'max:' . SongLyricsImporter::MAX_FILE_SIZE, 'extensions:ttml,xml,lrc,srt,ass,ssa'],
            'language' => ['nullable', 'string', Rule::in(array_keys($this->lyricsLanguages))],
        ], [], ['file' => __('lyrics file'), 'language' => __('language')]);

        try {
            if ($validator->fails()) {
                $this->dispatch('lyrics-file-failed', message: $validator->errors()->first());
                return;
            }

            $lyrics = app(SongLyricsImporter::class)->parseFile((string) $value->get(), $value->getClientOriginalName(), $this->lyricsLanguage ?: null);
            $this->dispatch('lyrics-file-read', document: SongLyricsDocument::fromLyrics($lyrics));
        } catch (LyricsImportException $exception) {
            $this->dispatch('lyrics-file-failed', message: $exception->getMessage());
        } finally {
            $value->delete();
        }
    }

    /**
     * Returns the markup of the lyrics view showing the document.
     *
     * @param mixed $document
     *
     * @return array
     */
    public function previewMarkup(mixed $document): array
    {
        try {
            $lyrics = SongLyricsDocument::toLyrics(SongLyricsDocument::withArtistIDs($document, $this->entry), $this->entry);
        } catch (LyricsImportException $exception) {
            return ['html' => null, 'error' => $exception->getMessage()];
        }

        return [
            'html' => view('song.lyrics', ['lyrics' => [
                'amID' => null,
                'offsetMs' => $lyrics['lyric_offset_ms'] ?? 0,
                'agents' => SongLyricsDocument::agentsForWeb($lyrics['agents']),
                'items' => SongLyricsController::buildItems(SongLyricsDocument::lineModels($lyrics)),
            ]])->render(),
            'error' => null,
        ];
    }

    /**
     * Returns the user's unsent lyrics of the song kept on the server.
     *
     * @return array
     */
    #[Renderless]
    public function syncedLyricsDraft(): array
    {
        if (!auth()->user()?->can('contribute')) {
            return ['draft' => null];
        }

        return rescue(function () {
            $draft = SongLyricDraft::where('user_id', '=', auth()->id())
                ->where('song_id', '=', $this->entry->id)
                ->first();

            return [
                'draft' => $draft === null ? null : [
                    'document' => SongLyricsDocument::withArtistPositions($draft->document, $this->entry),
                    'appleMusicID' => $draft->am_id === null ? null : (string) $draft->am_id,
                    'savedAt' => $draft->updated_at->getTimestampMs(),
                ],
            ];
        }, ['draft' => null]);
    }

    /**
     * Keeps the user's unsent lyrics of the song on the server.
     *
     * @param mixed       $document
     * @param string|null $appleMusicID
     *
     * @return array
     */
    #[Renderless]
    public function keepSyncedLyricsDraft(mixed $document, ?string $appleMusicID): array
    {
        abort_unless(auth()->user()?->can('contribute'), 403);

        $appleMusicID = $appleMusicID !== null && preg_match('/^[1-9]\d{0,18}$/', $appleMusicID) ? (int) $appleMusicID : null;
        $draft = rescue(fn () => SongLyricDraft::keep(auth()->user(), $this->entry, SongLyricsDocument::withArtistIDs($document, $this->entry), $appleMusicID));

        return ['savedAt' => $draft?->updated_at->getTimestampMs()];
    }

    /**
     * Deletes the user's unsent lyrics of the song from the server.
     *
     * @return void
     */
    #[Renderless]
    public function deleteSyncedLyricsDraft(): void
    {
        if (auth()->check()) {
            rescue(fn () => SongLyricDraft::discard(auth()->user(), $this->entry));
        }
    }

    /**
     * Check the edited lyrics and linked track and show the changes for review.
     *
     * @param mixed               $document
     * @param string|null         $appleMusicID
     * @param string|null         $storefront
     * @param ContributionService $contributionService
     *
     * @return array
     * @throws ValidationException
     */
    public function reviewLyrics(mixed $document, ?string $appleMusicID, ?string $storefront, ContributionService $contributionService): array
    {
        abort_unless(auth()->user()?->can('contribute'), 403);

        try {
            $lyrics = SongLyricsDocument::toLyrics(SongLyricsDocument::withArtistIDs($document, $this->entry), $this->entry);
        } catch (LyricsImportException $exception) {
            return ['error' => $exception->getMessage()];
        }

        Cache::put($this->lyricsCacheKey(), $lyrics, now()->addDay());
        $this->hasLyrics = true;
        $this->reviewedLanguage = $lyrics['language'];
        $this->reviewedSummary = SongLyricsDocument::summary($lyrics);

        if ($appleMusicID !== null && preg_match('/^[1-9]\d{0,18}$/', $appleMusicID) && $appleMusicID !== (string) $this->entry->am_id) {
            rescue(fn () => app(AppleMusicService::class)->catalogSong((int) $appleMusicID, array_filter([$storefront])), null, false);
            $this->values['am_id'] = $appleMusicID;
        }

        unset($this->replacedLyricIDs);
        $this->review($contributionService);

        return ['error' => null];
    }

    /**
     * Save the changes.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function save(ContributionService $contributionService): void
    {
        $hadLyrics = $this->hasLyrics;
        parent::save($contributionService);

        if ($hadLyrics && !$this->hasLyrics) {
            rescue(fn () => SongLyricDraft::discard(auth()->user(), $this->entry));
            $this->dispatch('lyrics-sent');
        }
    }

    /**
     * Take the lyrics out of the changes being reviewed.
     *
     * @return void
     */
    public function discardLyrics(): void
    {
        $this->forgetLyricsChanges();
        $this->closeReviewIfUnchanged();
        $this->refreshSummary();
    }

    /**
     * The language of the reviewed lyrics that replace the shown lyrics.
     *
     * @param SongLyric $lyric
     *
     * @return string|null
     */
    public function uploadReplacing(SongLyric $lyric): ?string
    {
        $primaryLanguage = fn (string $language) => strtolower(explode('-', $language)[0]);

        return $this->hasLyrics && $this->reviewedLanguage !== null && $primaryLanguage($this->reviewedLanguage) === $primaryLanguage($lyric->language)
            ? $this->reviewedLanguage
            : null;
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
        if (!$this->hasLyrics) {
            return [];
        }

        $seenEntries = array_map(fn (int $lyricID) => ['song_lyric_id' => $lyricID], $this->replacedLyricIDs);

        if (!$isStaging) {
            return ['synced_lyrics' => [$seenEntries ?: null, [['song_lyric_id' => 'edited:' . $this->reviewedLanguage]]]];
        }

        $lyrics = Cache::get($this->lyricsCacheKey());

        if (!is_array($lyrics)) {
            throw ValidationException::withMessages(['synced_lyrics' => __('Review the lyrics again before sending them.')]);
        }

        $lyric = app(SongLyricsImporter::class)->stage($this->entry, $lyrics, auth()->user());
        $stagedRecords[] = $lyric;

        return ['synced_lyrics' => [$seenEntries ?: null, [['song_lyric_id' => $lyric->id]]]];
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
        if (!$this->hasLyrics) {
            return [];
        }

        $user = auth()->user();
        $field = $this->entry::contributionField('synced_lyrics');
        $goesLive = $user !== null && $contributionService->goesLive('synced_lyrics', $field->risk, $user, $contributorLocks);
        $reviewChange = fn (string $id, string $label, ?string $oldValue, ?string $newValue) => [
            'id' => 'synced_lyrics-' . $id,
            'key' => 'synced_lyrics',
            'entry' => $id,
            'label' => $label,
            'textDiff' => null,
            'oldValue' => $oldValue,
            'newValue' => $newValue,
            'oldImages' => [],
            'newImages' => [],
            'undoCall' => 'discardLyrics',
            'isRemoval' => $newValue === null,
            'goesLive' => $goesLive,
            'risk' => $field->risk,
        ];
        $reviewChanges = [];

        foreach ($this->currentLyrics as $lyric) {
            if ($this->uploadReplacing($lyric) !== null) {
                $reviewChanges[] = $reviewChange('removed-' . $lyric->language, __('Removed from :x', ['x' => $field->name]), $this->lyricsSummary($lyric), null);
            }
        }

        $reviewChanges[] = $reviewChange('edited', __('Added to :x', ['x' => $field->name]), null, $this->reviewedSummary);

        return $reviewChanges;
    }

    /**
     * Drop the reviewed lyrics.
     *
     * @return void
     */
    protected function forgetLyricsChanges(): void
    {
        Cache::forget($this->lyricsCacheKey());
        $this->hasLyrics = false;
        $this->reviewedLanguage = null;
        $this->reviewedSummary = null;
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
        return [];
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
    }

    /**
     * The session key of the changes to the song's synced lyrics.
     *
     * @return string
     */
    protected function draftKey(): string
    {
        return 'song-lyrics-edit-draft.' . $this->entry->getKey();
    }

    /**
     * The cache key of the reviewed lyrics.
     *
     * @return string
     */
    private function lyricsCacheKey(): string
    {
        return 'lyrics-editor.' . auth()->id() . '.' . $this->entry->getKey();
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.song.lyrics-edit-form');
    }
}
