<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Platform;
use App\Models\Season;
use App\Models\Song;
use App\Models\StaffAction;
use App\Models\User;
use App\Models\Volume;
use App\Support\EntryPresentation;
use App\Support\StaffSubjectSearch;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class StaffLogService
{
    /**
     * The subjects whose names live in translations.
     *
     * @var string[]
     */
    const array TRANSLATED_SUBJECTS = [Anime::class, Manga::class, Game::class, LiveAction::class, Character::class, Season::class, Episode::class, Volume::class, Chapter::class, Song::class, Platform::class];

    /**
     * The names of the kinds of actions by value.
     *
     * @return array
     */
    public function actionNames(): array
    {
        return collect(StaffActionKind::getInstances())
            ->mapWithKeys(fn (StaffActionKind $kind) => [(string) $kind->value => $kind->description])
            ->sort()
            ->all();
    }

    /**
     * The query of the actions of a kind by staff members matching a username, newest first.
     *
     * @param string       $action      The value of the kind, or an empty string for every kind.
     * @param string       $username
     * @param Closure|null $prepareUser Adds what the caller needs to the query of each action's staff member.
     *
     * @return Builder
     */
    public function actions(string $action, string $username, ?Closure $prepareUser = null): Builder
    {
        $username = ltrim(trim($username), '@');
        $like = '%' . addcslashes($username, '%_\\') . '%';

        return StaffAction::query()
            ->with([
                'user' => $prepareUser ?? fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile)),
                'subject' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith([
                    ...array_fill_keys(self::TRANSLATED_SUBJECTS, ['translation']),
                    Anime::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    Manga::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    Game::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    LiveAction::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)],
                    Character::class => ['translation', ...EntryPresentation::withImages(MediaCollection::Profile)],
                    User::class => EntryPresentation::withImages(MediaCollection::Profile),
                ]),
            ])
            ->when(ctype_digit($action), fn ($query) => $query->where('action', '=', (int) $action))
            ->when($username !== '', fn ($query) => $query->whereIn('user_id', User::where('username', 'like', $like)->orWhere('slug', 'like', $like)->select('id')))
            ->orderByDesc('id');
    }

    /**
     * The subject of an action as a row.
     *
     * @param StaffAction $staffAction
     *
     * @return array
     */
    public function subject(StaffAction $staffAction): array
    {
        $subject = $staffAction->subject;
        $kind = Str::headline(class_basename((string) $staffAction->subject_type));
        $subjectKind = Str::lower(class_basename((string) $staffAction->subject_type));

        if (!$subject instanceof Model) {
            return ['name' => __(':x #:y', ['x' => $kind, 'y' => $staffAction->subject_id]), 'url' => null, 'image' => null, 'imageShape' => 'square', 'isNSFW' => false, 'kind' => $subjectKind, 'id' => (string) $staffAction->subject_id, 'contentKind' => null, 'exists' => false];
        }

        $name = $subject->getAttribute('username')
            ?? EntryPresentation::displayName($subject)
            ?? $subject->getAttribute('reference_name')
            ?? $subject->getAttribute('answer');
        $contentKind = array_search($subject::class, StaffContentService::KINDS, true);
        $isTitle = $subject instanceof Anime || $subject instanceof Manga || $subject instanceof Game || $subject instanceof LiveAction;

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
            'kind' => $subjectKind,
            'id' => (string) $subject->getKey(),
            'contentKind' => $contentKind === false ? null : $contentKind,
            'exists' => true,
        ];
    }

    /**
     * The details of an action as lines.
     *
     * @param StaffAction $staffAction
     *
     * @return string[]
     */
    public function details(StaffAction $staffAction): array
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
