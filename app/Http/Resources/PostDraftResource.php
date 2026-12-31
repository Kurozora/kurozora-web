<?php

namespace App\Http\Resources;

use App\Enums\MentionableType;
use App\Enums\ShareCardKind;
use App\Enums\SpoilerSubjectType;
use App\Models\Post;
use App\Models\PostBoard;
use App\Models\PostDraft;
use App\Models\PostPollOption;
use App\Models\PostRecap;
use App\Support\ClientKinds;
use App\Support\PollRelease;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostDraftResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var PostDraft $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $parentPost = $this->resource->parentPost;

        return [
            'id' => (string) $this->resource->id,
            'type' => 'feed-message-drafts',
            'href' => route('api.feed.drafts.update', $this->resource, false),
            'attributes' => [
                'content' => $this->resource->content ?? '',
                'mentions' => $this->mentions($this->resource->mentions),
                'poll' => $this->poll($this->resource->poll),
                'card' => $this->card($this->resource->card),
                'board' => PostBoard::makeFrom($this->resource->board)?->forResource(),
                'recap' => PostRecap::makeFrom($this->resource->recap)?->forResource(auth()->user()),
                'thread' => array_map(fn (array $followUp) => [
                    'content' => $followUp['content'] ?? '',
                    'mentions' => $this->mentions($followUp['mentions'] ?? null),
                    'poll' => $this->poll($followUp['poll'] ?? null),
                    'card' => $this->card($followUp['card'] ?? null),
                    'board' => PostBoard::makeFrom($followUp['board'] ?? null)?->forResource(),
                    'recap' => PostRecap::makeFrom($followUp['recap'] ?? null)?->forResource(auth()->user()),
                    'isNSFW' => $followUp['is_nsfw'],
                    'isSpoiler' => $followUp['is_spoiler'],
                ], $this->resource->thread ?? []),
                'audience' => $this->resource->audience->value,
                'replyPermission' => $this->resource->reply_permission->value,
                'isNSFW' => $this->resource->is_nsfw,
                'isReply' => $this->resource->is_reply,
                'isRepost' => $this->resource->is_repost,
                'isSpoiler' => $this->resource->is_spoiler,
                'spoiler' => $this->spoiler($this->resource->spoiler),
                'scheduledAt' => $this->resource->scheduled_at?->timestamp,
                'updatedAt' => $this->resource->updated_at->timestamp,
            ],
            'relationships' => $parentPost === null ? (object) [] : [
                'parent' => [
                    'data' => PostResourceBasic::collection([$parentPost]),
                ],
            ],
        ];
    }

    /**
     * Returns the titles mentioned in a post of the draft.
     *
     * @param array|null $mentions
     *
     * @return array
     */
    private function mentions(?array $mentions): array
    {
        $shownMentions = array_filter(
            $mentions ?? [],
            fn (array $mention) => ClientKinds::includesLiveAction() || strcasecmp($mention['type'], MentionableType::LiveAction()->key) !== 0
        );

        return array_map(fn (array $mention) => [
            'type' => $mention['type'],
            'id' => (string) $mention['id'],
        ], array_values($shownMentions));
    }

    /**
     * Returns the poll of a post of the draft.
     *
     * @param array|null $poll
     *
     * @return array|null
     */
    private function poll(?array $poll): ?array
    {
        if ($poll === null) {
            return null;
        }

        $options = array_map(strval(...), array_values($poll['options'] ?? []));
        $release = PollRelease::find($poll['closes_with'] ?? null);

        return [
            'options' => $options,
            'subjects' => array_map(
                fn (int $position) => PostPollOption::describe(Post::pollSubject($poll['subjects'][$position] ?? null)),
                array_keys($options)
            ),
            'duration' => (int) $poll['duration'],
            'closesWith' => $release === null ? null : PollRelease::forClient($release),
        ];
    }

    /**
     * Returns what the draft spoils.
     *
     * @param array|null $spoiler
     *
     * @return array|null
     */
    private function spoiler(?array $spoiler): ?array
    {
        $isShown = ClientKinds::includesLiveAction() || ($spoiler['type'] ?? null) !== SpoilerSubjectType::LiveAction;

        return $isShown ? $spoiler : null;
    }

    /**
     * Returns the card of a post of the draft.
     *
     * @param array|null $card
     *
     * @return array|null
     */
    private function card(?array $card): ?array
    {
        if ($card !== null && !ClientKinds::includesLiveAction() && $card['type'] === ShareCardKind::LiveAction()->clientName()) {
            return null;
        }

        return $card === null ? null : [
            'type' => $card['type'],
            'id' => $card['id'],
            'style' => $card['style'],
            'showsStatus' => $card['shows_status'],
            'showsRating' => $card['shows_rating'],
            'lines' => $card['lines'],
        ];
    }
}
