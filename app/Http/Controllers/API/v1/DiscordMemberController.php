<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetDiscordMembersRequest;
use App\Http\Requests\GetUpNextEpisodesRequest;
use App\Http\Resources\EpisodeResourceIdentity;
use App\Models\DiscordConnection;
use App\Models\Episode;
use Illuminate\Http\JsonResponse;

class DiscordMemberController extends Controller
{
    /**
     * Returns which of the given Discord accounts are connected, and their membership.
     *
     * @param GetDiscordMembersRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetDiscordMembersRequest $request): JsonResponse
    {
        $members = DiscordConnection::with(['user:id,is_pro,is_subscribed'])
            ->whereIn('discord_user_id', $request->validated('ids'))
            ->get()
            ->whereNotNull('user')
            ->map(fn (DiscordConnection $discordConnection) => [
                'id' => $discordConnection->discord_user_id,
                'type' => 'discord-members',
                'attributes' => [
                    'isPro' => $discordConnection->user->is_pro,
                    'isSubscribed' => $discordConnection->user->is_subscribed,
                ],
            ]);

        return JSONResult::success([
            'data' => $members->values(),
        ]);
    }

    /**
     * Returns the next episode of each anime the member is watching.
     *
     * @param GetUpNextEpisodesRequest $request
     *
     * @return JsonResponse
     */
    public function upNext(GetUpNextEpisodesRequest $request): JsonResponse
    {
        $episodes = auth()->user()->up_next_episodes()
            ->limit($request->validated('limit') ?? 25)
            ->get()
            ->map(fn (Episode $episode) => array_merge(EpisodeResourceIdentity::make($episode)->toArray($request), [
                'attributes' => [
                    'showTitle' => $episode->anime?->title,
                    'title' => $episode->title,
                    'numberTotal' => $episode->number_total,
                    'url' => route('episodes.details', $episode),
                ],
            ]));

        return JSONResult::success([
            'data' => $episodes,
        ]);
    }
}
