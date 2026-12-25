<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Platform;
use App\Models\Season;
use App\Models\Song;
use App\Models\StaffAction;
use App\Models\User;
use App\Models\Volume;
use App\Support\EntryPresentation;
use App\Support\StaffSubjectSearch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StaffLog extends Component
{
    use WithPagination;

    /**
     * The most actions a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The subjects whose names live in translations.
     *
     * @var string[]
     */
    const array TRANSLATED_SUBJECTS = [Anime::class, Manga::class, Game::class, Character::class, Season::class, Episode::class, Volume::class, Chapter::class, Song::class, Platform::class];

    /**
     * The kind of action listed, or every kind when empty.
     *
     * @var string $action
     */
    #[Url]
    public string $action = '';

    /**
     * The username of the staff member whose actions are listed.
     *
     * @var string $username
     */
    #[Url]
    public string $username = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);
    }

    /**
     * Start from the first page when the filters change.
     *
     * @return void
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * The names of the kinds of actions.
     *
     * @return array
     */
    #[Computed]
    public function actionNames(): array
    {
        return collect(StaffActionKind::getInstances())
            ->mapWithKeys(fn (StaffActionKind $kind) => [(string) $kind->value => $kind->description])
            ->sort()
            ->all();
    }

    /**
     * The actions matching the filters, newest first.
     *
     * @return Paginator
     */
    #[Computed]
    public function actions(): Paginator
    {
        $username = trim($this->username);

        return StaffAction::query()
            ->with([
                'user' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile)),
                'subject' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith([
                    ...array_fill_keys(self::TRANSLATED_SUBJECTS, ['translation']),
                    Anime::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    Manga::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    Game::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    Character::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Profile)],
                    User::class => EntryPresentation::withImages(MediaCollection::Profile),
                ]),
            ])
            ->when(ctype_digit($this->action), fn ($query) => $query->where('action', '=', (int) $this->action))
            ->when($username !== '', fn ($query) => $query->whereIn('user_id', User::where('username', 'like', '%' . addcslashes(ltrim($username, '@'), '%_\\') . '%')->orWhere('slug', 'like', '%' . addcslashes(ltrim($username, '@'), '%_\\') . '%')->select('id')))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.staff-log', [
            'subjectOf' => fn (StaffAction $staffAction) => $this->subject($staffAction),
            'detailsOf' => fn (StaffAction $staffAction) => $this->details($staffAction),
        ]);
    }

    /**
     * The name and address of an action's subject.
     *
     * @param StaffAction $staffAction
     *
     * @return array
     */
    private function subject(StaffAction $staffAction): array
    {
        $subject = $staffAction->subject;
        $kind = Str::headline(class_basename((string) $staffAction->subject_type));

        if (!$subject instanceof Model) {
            return ['name' => __(':x #:y', ['x' => $kind, 'y' => $staffAction->subject_id]), 'url' => null, 'image' => null, 'imageShape' => 'square', 'isNSFW' => false];
        }

        $name = $subject->getAttribute('username')
            ?? $subject->getAttribute('title')
            ?? $subject->getAttribute('name')
            ?? $subject->getAttribute('reference_name')
            ?? $subject->getAttribute('answer');
        $contentKind = array_search($subject::class, ContentList::KINDS, true);
        $isTitle = $subject instanceof Anime || $subject instanceof Manga || $subject instanceof Game;

        return [
            'name' => is_string($name) && $name !== '' ? __(':x: :y', ['x' => $kind, 'y' => $name]) : __(':x #:y', ['x' => $kind, 'y' => $subject->getKey()]),
            'url' => match (true) {
                $subject instanceof User => route('staff.users.show', $subject),
                $contentKind !== false => route('staff.content.edit', [$contentKind, $subject->getKey()]),
                default => StaffSubjectSearch::detailsURL($subject),
            },
            'image' => match (true) {
                $subject instanceof User => $subject->getFirstMediaUrl(MediaCollection::Profile) ?: asset('images/placeholders/user_profile.webp'),
                $isTitle => EntryPresentation::firstImage($subject, MediaCollection::Poster, 'anime_poster'),
                $subject instanceof Character => EntryPresentation::firstImage($subject, MediaCollection::Profile, 'person_poster'),
                default => null,
            },
            'imageShape' => match (true) {
                $subject instanceof User, $subject instanceof Character => 'circle',
                $isTitle => 'poster',
                default => 'square',
            },
            'isNSFW' => EntryPresentation::isAboveViewerTvRating($subject),
        ];
    }

    /**
     * An action's details as lines of text.
     *
     * @param StaffAction $staffAction
     *
     * @return string[]
     */
    private function details(StaffAction $staffAction): array
    {
        $details = (array) ($staffAction->details ?? []);
        $format = fn (mixed $value) => is_scalar($value) || $value === null ? var_export($value, true) : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (isset($details['changes']) && is_array($details['changes'])) {
            return collect($details['changes'])
                ->map(fn (mixed $change, string $key) => is_array($change) && (array_key_exists('old', $change) || array_key_exists('new', $change))
                    ? $key . ': ' . (array_key_exists('old', $change) ? $format($change['old']) . ' → ' : '') . $format($change['new'] ?? null)
                    : $key . ': ' . $format($change))
                ->values()
                ->all();
        }

        return collect($details)
            ->map(fn (mixed $value, string|int $key) => $key . ': ' . $format($value))
            ->values()
            ->all();
    }
}
