<?php

namespace App\Http\Resources;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Services\ModerationService;
use App\Support\ModeratedItemCards;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ModeratedItemResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Model $resource
     */
    public $resource;

    /**
     * The item as the card the staff pages show.
     *
     * @var array $card
     */
    private array $card;

    /**
     * Create a new resource instance.
     *
     * @param Model $resource
     * @param array $card
     */
    public function __construct(Model $resource, array $card)
    {
        parent::__construct($resource);
        $this->card = $card;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $item = $this->resource;
        $card = $this->card;
        $user = $item->relationLoaded('user') ? $item->user : null;

        return [
            'id' => (string) $item->getKey(),
            'type' => 'moderated-items',
            'href' => '',
            'attributes' => [
                'kind' => ModerationService::kindOf($item::class),
                'kindName' => $card['kind'],
                'text' => filled($card['text']) ? $card['text'] : null,
                'isTextEditable' => $card['isTextEditable'],
                'isTextRequired' => $card['isTextRequired'],
                'facts' => $card['facts'],
                'flags' => collect(ModeratedItemCards::flagsFor($item::class))
                    ->map(fn (string $name, string $key) => ['key' => $key, 'name' => $name, 'isOn' => $card['flags'][$key] ?? false])
                    ->values()
                    ->all(),
                'openReportsCount' => $card['openReports'],
                'entryName' => $card['context']['label'] ?? null,
                'entryDetail' => $card['context']['detail'] ?? null,
                'entryImageURL' => $card['context']['image'] ?? null,
                'isEntryNSFW' => (bool) ($card['context']['isNSFW'] ?? false),
                'webURL' => $card['url'],
                'createdAt' => $item->created_at?->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => $user === null ? [] : UserResourceBasic::collection([$user]),
                ],
            ] + $this->entryRelationship(),
        ];
    }

    /**
     * The entry the item belongs to.
     *
     * @return array
     */
    private function entryRelationship(): array
    {
        [$type, $id] = ModeratedItemCards::contextOf($this->resource) ?? [null, null];

        if ($type === null) {
            return [];
        }

        return match (Relation::getMorphedModel($type) ?? $type) {
            Anime::class => ['shows' => ['data' => AnimeResourceIdentity::collection([$id])]],
            Manga::class => ['literatures' => ['data' => LiteratureResourceIdentity::collection([$id])]],
            Game::class => ['games' => ['data' => GameResourceIdentity::collection([$id])]],
            LiveAction::class => ['liveActions' => ['data' => LiveActionResourceIdentity::collection([$id])]],
            Episode::class => ['episodes' => ['data' => EpisodeResourceIdentity::collection(Episode::withoutGlobalScopes()->whereKey($id)->get(['id', 'public_id']))]],
            Character::class => ['characters' => ['data' => CharacterResourceIdentity::collection([$id])]],
            Person::class => ['people' => ['data' => PersonResourceIdentity::collection([$id])]],
            Song::class => ['songs' => ['data' => SongResourceIdentity::collection([$id])]],
            Studio::class => ['studios' => ['data' => StudioResourceIdentity::collection([$id])]],
            default => [],
        };
    }
}
