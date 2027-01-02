<?php

namespace App\Http\Resources;

use App\Enums\ChangeStatus;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\Episode;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Season;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\TitleDuplicate;
use App\Models\Volume;
use App\Support\ContributionFormatter;
use App\Support\ContributionSourceClassifier;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContributionResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Contribution $resource
     */
    public $resource;

    /**
     * The formatter for the page the contribution is on.
     *
     * @var ContributionFormatter $formatter
     */
    private ContributionFormatter $formatter;

    /**
     * What staff reviewers see about the contribution.
     *
     * @var array|null $reviewContext
     */
    private ?array $reviewContext;

    /**
     * Create a new resource instance.
     *
     * @param Contribution          $resource
     * @param ContributionFormatter $formatter
     * @param array|null            $reviewContext The author's record, the community votes, and the source's record.
     */
    public function __construct(Contribution $resource, ContributionFormatter $formatter, ?array $reviewContext = null)
    {
        parent::__construct($resource);

        $this->formatter = $formatter;
        $this->reviewContext = $reviewContext;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = ContributionResourceIdentity::make($this->resource)->toArray($request);
        $contribution = $this->resource;

        return array_merge($resource, [
            'attributes' => [
                'kind' => $contribution->kind->value,
                'status' => $contribution->status->value,
                'importer' => $contribution->importRun?->importer->description,
                'note' => $contribution->note,
                'sourceURL' => $contribution->source_url,
                'sourceKind' => ContributionSourceClassifier::kind($contribution->source_url, $contribution->relationLoaded('model') ? $contribution->model : null),
                'entryName' => $contribution->relationLoaded('model') ? $this->formatter->entryName($contribution) : null,
                'entryKind' => match (Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type) {
                    Manga::class => 'manga',
                    Game::class => 'games',
                    LiveAction::class => 'live-action',
                    Season::class => 'seasons',
                    Episode::class => 'episodes',
                    Volume::class => 'volumes',
                    Chapter::class => 'chapters',
                    Person::class => 'people',
                    Character::class => 'characters',
                    Studio::class => 'studios',
                    Song::class => 'songs',
                    Franchise::class => 'franchises',
                    Tag::class => 'tags',
                    Genre::class => 'genres',
                    Theme::class => 'themes',
                    Platform::class => 'platforms',
                    Player::class => 'players',
                    Provider::class => 'providers',
                    default => 'anime',
                },
                'entryID' => match (true) {
                    $contribution->model_id === null => null,
                    $contribution->relationLoaded('model') && ($contribution->model instanceof Episode || $contribution->model instanceof Season || $contribution->model instanceof Volume || $contribution->model instanceof Chapter) => $contribution->model->public_id,
                    default => (string) $contribution->model_id,
                },
                'changes' => $contribution->fieldChanges
                    ->map(fn (ContributionChange $change) => [
                        'id' => (string) $change->id,
                        'field' => $change->field,
                        'name' => $this->formatter->fieldName($contribution, $change),
                        'oldValue' => $this->formatter->value($contribution, $change, $change->old_value),
                        'newValue' => $this->formatter->value($contribution, $change, $change->new_value),
                        'currentValue' => $change->status->is(ChangeStatus::Pending) ? $this->formatter->value($contribution, $change, $this->formatter->currentValue($change)) : null,
                        'status' => $change->status->value,
                        'statusName' => $this->formatter->statusName($change),
                        'reviewNote' => $change->review_note,
                        'reviewedAt' => $change->reviewed_at?->timestamp,
                        'isReverted' => $change->reverted_by_change_id !== null,
                    ] + array_filter([
                        'oldImageURLs' => $this->formatter->imageUrls($contribution, $change, $change->old_value),
                        'newImageURLs' => $this->formatter->imageUrls($contribution, $change, $change->new_value),
                    ]) + ($this->reviewContext === null ? [] : [
                        'communityVotes' => $this->reviewContext['voteSummaries'][$change->id] ?? null,
                    ]))
                    ->values()
                    ->all(),
                'createdAt' => $contribution->created_at->timestamp,
                'takesEffectAt' => $contribution->takes_effect_at?->timestamp,
            ] + ($contribution->relationLoaded('titleMerge') && $contribution->titleMerge !== null ? [
                'mergedIntoID' => (string) $contribution->titleMerge->keeper_id,
            ] : []) + ($contribution->relationLoaded('titleDuplicates') && $contribution->titleDuplicates->isNotEmpty() ? [
                'duplicateOfIDs' => $contribution->titleDuplicates->map(fn (TitleDuplicate $duplicate) => (string) $duplicate->keeper_id)->all(),
            ] : []) +($this->reviewContext === null ? [] : [
                'authorRecord' => [
                    'tier' => $contribution->user?->effectiveContributorTier()->value,
                    'acceptedCount' => $this->reviewContext['authorRecord']['accepted'] ?? 0,
                    'rejectedOrRevertedCount' => $this->reviewContext['authorRecord']['bad'] ?? 0,
                ],
                'sourceRecord' => $this->reviewContext['sourceRecord'] ?? null,
            ]),
            'relationships' => [
                'users' => [
                    'data' => $contribution->user === null ? [] : UserResourceBasic::collection([$contribution->user]),
                ],
            ] + ($contribution->relationLoaded('model') && $contribution->model instanceof Anime ? [
                'shows' => [
                    'data' => AnimeResourceBasic::collection([$contribution->model]),
                ],
            ] : []),
        ]);
    }
}
