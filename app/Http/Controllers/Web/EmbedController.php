<?php

namespace App\Http\Controllers\Web;

use App\Enums\VideoSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShareCardRequest;
use App\Http\Resources\LibraryEmbedListResource;
use App\Models\Episode;
use App\Models\LibraryEmbed;
use App\Models\Song;
use App\Services\LibraryEmbedCardService;
use App\Support\ShareCardContent;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

class EmbedController extends Controller
{
    /**
     * Show the embeddable player of an episode.
     *
     * @param Request $request
     * @param Episode $episode
     *
     * @return Application|Factory|View
     */
    public function episode(Request $request, Episode $episode): Application|Factory|View
    {
        $episode->loadMissing([
            'anime' => function (HasOneThrough $hasOneThrough) {
                $hasOneThrough->with([
                    'genres',
                    'media',
                    'studios',
                    'translation',
                    'orderedVideos',
                    'videos',
                ]);
            },
            'media',
            'mediaStat',
            'translation',
            'videos',
        ]);

        $anime = $episode->anime;
        $video = $episode->videos->firstWhere('source', '=', VideoSource::Default()->value)
            ?? $episode->videos->first();

        if ($video !== null) {
            $video->setRelation('videoable', $episode->withoutRelations()->setRelation('media', $episode->media));
        } else {
            $video = $anime?->orderedVideos->first()
                ?->setRelation('videoable', $anime->withoutRelations()->setRelation('media', $anime->media));
        }

        $schema = $episode->toSchemaOrg();
        $schema['@graph'][0]['url'] = route('embed.episodes', $episode);

        return view('embed.episode', [
            'episode' => $episode,
            'anime' => $anime,
            'video' => $video,
            'timestamp' => $request->integer('t'),
            'schema' => $schema,
        ]);
    }

    /**
     * Show the embeddable player of a song.
     *
     * @param Song $song
     *
     * @return Application|Factory|View
     */
    public function song(Song $song): Application|Factory|View
    {
        $song->load(['media']);

        return view('embed.song', [
            'song' => $song,
        ]);
    }

    /**
     * Show the card of a page.
     *
     * @param ShareCardRequest $request
     *
     * @return Application|Factory|View
     */
    public function card(ShareCardRequest $request): Application|Factory|View
    {
        $content = new ShareCardContent($request->sharedModel(), $request->lineKeys());
        $content->showState(
            $request->filled('status') ? $request->integer('status') : null,
            $request->filled('rating') ? $request->float('rating') : null,
        );

        return view('embed.card', [
            'content' => $content,
            'style' => $request->integer('style'),
        ]);
    }

    /**
     * Show the titles of a library list the user embeds.
     *
     * @param Request      $request
     * @param LibraryEmbed $libraryEmbed
     *
     * @return Application|Factory|View
     */
    public function library(Request $request, LibraryEmbed $libraryEmbed): Application|Factory|View
    {
        abort_if($this->isDirectVisit($request), 403);

        $libraryEmbed->loadMissing(['user']);
        $titles = $libraryEmbed->titles();

        return view('embed.library', [
            'libraryEmbed' => $libraryEmbed,
            'titles' => $titles,
            'userRatings' => $libraryEmbed->userRatings($titles),
            'watchedEpisodeCounts' => $libraryEmbed->watchedEpisodeCounts($titles),
        ]);
    }

    /**
     * Show the titles of a library list the user embeds as JSON.
     *
     * @param Request      $request
     * @param LibraryEmbed $libraryEmbed
     *
     * @return JsonResponse
     */
    public function libraryJson(Request $request, LibraryEmbed $libraryEmbed): JsonResponse
    {
        $origin = $request->headers->get('Origin');

        abort_if($this->isDirectVisit($request) || ($origin !== null && !$libraryEmbed->allowsOrigin($origin)), 403);

        $libraryEmbed->loadMissing(['user']);
        $headers = ['Vary' => 'Origin'];

        if ($origin !== null) {
            $headers['Access-Control-Allow-Origin'] = $origin;
        }

        return response()->json(LibraryEmbedListResource::make($libraryEmbed), 200, $headers);
    }

    /**
     * Show the image card of a library list the user embeds.
     *
     * @param Request                 $request
     * @param LibraryEmbed            $libraryEmbed
     * @param LibraryEmbedCardService $libraryEmbedCardService
     *
     * @return Response
     */
    public function libraryCard(Request $request, LibraryEmbed $libraryEmbed, LibraryEmbedCardService $libraryEmbedCardService): Response
    {
        abort_if($this->isDirectVisit($request), 403);

        return response($libraryEmbedCardService->render($libraryEmbed), 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'private, max-age=1800',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
            'Vary' => 'Sec-Fetch-Dest',
        ]);
    }

    /**
     * Whether the request opens an embed as a page of its own.
     *
     * @param Request $request
     *
     * @return bool
     */
    private function isDirectVisit(Request $request): bool
    {
        return $request->headers->get('Sec-Fetch-Dest') === 'document';
    }
}
