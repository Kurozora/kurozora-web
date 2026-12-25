<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Episode;
use App\Models\FeedMessage;
use App\Models\Game;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\Season;
use App\Models\StaffAction;
use App\Models\Studio;
use App\Models\Theme;
use App\Models\User;
use App\Models\Volume;
use App\Observers\MediaRatingObserver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Collection;

final class ModeratedItemCards
{
    /**
     * The kinds of entries that carry a TV rating.
     *
     * @var string[]
     */
    const array TV_RATED_KINDS = [Anime::class, Manga::class, Game::class, Season::class, Episode::class, Volume::class, Chapter::class, Studio::class, Genre::class, Theme::class];

    /**
     * Limits a query to the items on entries within the viewer's TV rating.
     *
     * @param Builder $query
     * @param string  $modelClass
     *
     * @return Builder
     */
    public static function whereWithinTvRating(Builder $query, string $modelClass): Builder
    {
        $tvRating = request()->tvRating();
        $relation = match ($modelClass) {
            MediaRating::class, ParentalGuideEntry::class => 'model',
            Comment::class => 'commentable',
            default => null,
        };

        if ($relation === null || $tvRating <= 0) {
            return $query;
        }

        $model = $query->getModel();
        $typeColumn = $model->qualifyColumn($model->{$relation}()->getMorphType());
        $ratedTypes = array_map(fn (string $kind) => (new $kind)->getMorphClass(), self::TV_RATED_KINDS);

        return $query->where(fn (Builder $query) => $query
            ->whereNotIn($typeColumn, $ratedTypes)
            ->orWhereHasMorph($relation, self::TV_RATED_KINDS, fn (Builder $query) => $query->withoutGlobalScopes()->where($query->getModel()->getQualifiedTvRatingColumn(), '<=', $tvRating)));
    }

    /**
     * The column holding the text of a kind of item.
     *
     * @param string $modelClass
     *
     * @return string|null
     */
    public static function textColumn(string $modelClass): ?string
    {
        return match ($modelClass) {
            MediaRating::class => 'description',
            ParentalGuideEntry::class => 'reason',
            Comment::class, FeedMessage::class => 'content',
            default => null,
        };
    }

    /**
     * Whether a kind of item needs text.
     *
     * @param string $modelClass
     *
     * @return bool
     */
    public static function isTextRequired(string $modelClass): bool
    {
        return $modelClass === Comment::class || $modelClass === FeedMessage::class;
    }

    /**
     * Replace the text of an item.
     *
     * @param Model  $item
     * @param string $text
     * @param User   $staffMember
     *
     * @return void
     *
     * @throws ValidationException
     */
    public static function replaceText(Model $item, string $text, User $staffMember): void
    {
        $column = self::textColumn($item::class);
        abort_if($column === null, 404);

        $text = trim($text);
        $oldText = trim((string) $item->getAttribute($column));

        if ($text === '' && self::isTextRequired($item::class)) {
            throw ValidationException::withMessages(['text' => __('Write the text, or delete it instead.')]);
        }

        if ($text === $oldText) {
            return;
        }

        DB::transaction(function () use ($item, $column, $text, $oldText, $staffMember) {
            if ($item instanceof MediaRating) {
                MediaRatingObserver::moderating($item, fn () => $item->update([
                    'description' => $text === '' ? null : $text,
                    'is_low_effort' => LowEffortReviewDetector::detect($text),
                ]));
            } else {
                $item->update([$column => $text === '' ? null : $text]);
            }

            StaffAction::record(StaffActionKind::EditUserText, $item, $staffMember, ['old' => $oldText, 'new' => $text]);
        });
    }

    /**
     * The relations a card reads, for a kind of item.
     *
     * @param string $modelClass
     *
     * @return array
     */
    public static function eagerLoads(string $modelClass): array
    {
        return [
            'user' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile)),
            ...($modelClass === FeedMessage::class ? ['parentMessage.user:id,username,slug'] : []),
        ];
    }

    /**
     * The flags moderators can turn on and off for a kind of item, with their names.
     *
     * @param string $modelClass
     *
     * @return array
     */
    public static function flagsFor(string $modelClass): array
    {
        return match ($modelClass) {
            MediaRating::class => ['is_elevated' => __('Community Pick'), 'is_spoiler' => __('Spoiler')],
            FeedMessage::class => ['is_spoiler' => __('Spoiler'), 'is_nsfw' => __('NSFW')],
            Comment::class => ['is_spoiler' => __('Spoiler'), 'is_nsfw' => __('NSFW'), 'is_nsfl' => __('NSFL'), 'is_locked' => __('Locked')],
            ParentalGuideEntry::class => ['is_spoiler' => __('Spoiler'), 'is_hidden' => __('Hidden')],
            default => [],
        };
    }

    /**
     * The name of a kind of item.
     *
     * @param string $modelClass
     *
     * @return string
     */
    public static function kindName(string $modelClass): string
    {
        return match ($modelClass) {
            MediaRating::class => __('Review'),
            FeedMessage::class => __('Feed Message'),
            Comment::class => __('Comment'),
            ParentalGuideEntry::class => __('Parental Guide Entry'),
            default => class_basename($modelClass),
        };
    }

    /**
     * The items as cards by kind and ID.
     *
     * @param Collection $items
     *
     * @return array
     */
    public static function make(Collection $items): array
    {
        $contexts = StaffSubjectSearch::rows($items
            ->map(fn (Model $item) => self::contextOf($item))
            ->filter()
            ->unique(fn (array $pair) => implode(':', $pair))
            ->values()
            ->all());

        return $items
            ->mapWithKeys(fn (Model $item) => [$item::class . ':' . $item->getKey() => self::card($item, $contexts)])
            ->all();
    }

    /**
     * The kind and ID of what an item belongs to.
     *
     * @param Model $item
     *
     * @return array|null
     */
    private static function contextOf(Model $item): ?array
    {
        return match (true) {
            $item instanceof MediaRating, $item instanceof ParentalGuideEntry => [$item->model_type, (int) $item->model_id],
            $item instanceof Comment => [$item->commentable_type, (int) $item->commentable_id],
            default => null,
        };
    }

    /**
     * An item as a card.
     *
     * @param Model $item
     * @param array $contexts
     *
     * @return array
     */
    private static function card(Model $item, array $contexts): array
    {
        $context = self::contextOf($item);
        $contextRow = $context === null ? null : ($contexts[$context[0] . ':' . $context[1]] ?? null);

        return [
            'id' => $item->getKey(),
            'kind' => self::kindName($item::class),
            'user' => $item->user,
            'text' => (string) $item->getAttribute(self::textColumn($item::class) ?? 'content'),
            'isTextEditable' => self::textColumn($item::class) !== null,
            'isTextRequired' => self::isTextRequired($item::class),
            'createdAt' => $item->created_at,
            'context' => $contextRow,
            'facts' => array_values(array_filter(match (true) {
                $item instanceof MediaRating => [
                    __(':x out of 5', ['x' => rtrim(rtrim(number_format((float) $item->rating, 1), '0'), '.')]),
                    $item->is_low_effort ? __('Low effort') : null,
                ],
                $item instanceof ParentalGuideEntry => [
                    $item->category?->description,
                    $item->rating?->description,
                    $item->frequency?->description,
                ],
                $item instanceof FeedMessage => [
                    $item->is_reply && $item->parentMessage?->user !== null ? __('Reply to :x', ['x' => $item->parentMessage->user->username]) : null,
                    $item->is_reshare && $item->parentMessage?->user !== null ? __('Reshare of :x', ['x' => $item->parentMessage->user->username]) : null,
                ],
                default => [],
            })),
            'flags' => collect(self::flagsFor($item::class))->mapWithKeys(fn (string $name, string $flag) => [$flag => (bool) $item->getAttribute($flag)])->all(),
            'openReports' => (int) $item->getAttribute('open_reports_count'),
            'url' => $item instanceof FeedMessage ? route('feed.details', $item) : ($contextRow['url'] ?? null),
        ];
    }
}
