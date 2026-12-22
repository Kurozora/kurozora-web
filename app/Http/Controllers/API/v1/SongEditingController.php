<?php

namespace App\Http\Controllers\API\v1;

use App\Exceptions\LyricsImportException;
use App\Helpers\JSONResult;
use App\Http\Requests\ConvertSongLyricsRequest;
use App\Http\Requests\KeepSongLyricDraftRequest;
use App\Http\Requests\StageSongLyricsRequest;
use App\Http\Resources\SongLyricDraftResource;
use App\Http\Resources\SongLyricResource;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongLyricDraft;
use App\Services\SongLyricsImporter;
use App\Support\SongLyricsDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class SongEditingController extends LookupEditingController
{
    const string MODEL = Song::class;

    /**
     * The most synced lyrics a person can add for review in an hour.
     *
     * @var int
     */
    const int LYRICS_STAGES_PER_HOUR = 30;

    /**
     * The most lyrics files a person can read in an hour.
     *
     * @var int
     */
    const int LYRICS_CONVERSIONS_PER_HOUR = 60;

    /**
     * Returns every shown set of synced lyrics of the song.
     *
     * @param Song $song
     *
     * @return JsonResponse
     */
    public function lyrics(Song $song): JsonResponse
    {
        $lyrics = SongLyric::where('song_id', '=', $song->id)
            ->where('status', '=', 'approved')
            ->with(['lines.words'])
            ->orderBy('id')
            ->get();

        return JSONResult::success([
            'data' => SongLyricResource::collection($lyrics),
        ]);
    }

    /**
     * Keeps synced lyrics from the editor or a TTML file hidden so a change can add them to the song.
     *
     * @param StageSongLyricsRequest $request
     * @param Song                   $song
     * @param SongLyricsImporter     $importer
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageLyrics(StageSongLyricsRequest $request, Song $song, SongLyricsImporter $importer): JsonResponse
    {
        $rateLimitKey = 'song-lyrics-stages:' . auth()->id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::LYRICS_STAGES_PER_HOUR)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateLimitKey), __('You’re adding synced lyrics too quickly. Try again later.'));
        }

        $file = $request->file('file');

        try {
            $lyrics = $file === null
                ? SongLyricsDocument::toLyrics($request->validated('lyrics'), $song)
                : $importer->parse((string) $file->get(), $request->validated('language'));
        } catch (LyricsImportException $exception) {
            throw ValidationException::withMessages([$file === null ? 'lyrics' : 'file' => [$exception->getMessage()]]);
        }

        RateLimiter::hit($rateLimitKey, 3600);
        $lyric = $importer->stage($song, $lyrics, auth()->user());

        return JSONResult::success([
            'data' => [SongLyricResource::make($lyric->load(['lines.words']))],
        ]);
    }

    /**
     * Deletes synced lyrics the signed-in user added and didn't send.
     *
     * @param Song      $song
     * @param SongLyric $lyric
     *
     * @return JsonResponse
     */
    public function removeStagedLyrics(Song $song, SongLyric $lyric): JsonResponse
    {
        if ($lyric->song_id === $song->id && $lyric->isStagedBy(auth()->user()) && !$lyric->isAwaitingReview()) {
            $lyric->forceDelete();
        }

        return JSONResult::success();
    }

    /**
     * Returns the user's unsent lyrics of the song.
     *
     * @param Song $song
     *
     * @return JsonResponse
     */
    public function lyricsDraft(Song $song): JsonResponse
    {
        $draft = SongLyricDraft::where('user_id', '=', auth()->id())
            ->where('song_id', '=', $song->id)
            ->first();

        return JSONResult::success([
            'data' => $draft === null ? [] : [SongLyricDraftResource::make($draft)],
        ]);
    }

    /**
     * Keeps the user's unsent lyrics of the song so any of their devices can continue them.
     *
     * @param KeepSongLyricDraftRequest $request
     * @param Song                      $song
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function keepLyricsDraft(KeepSongLyricDraftRequest $request, Song $song): JsonResponse
    {
        $draft = SongLyricDraft::keep(auth()->user(), $song, $request->validated('lyrics'), $request->validated('amID'))
            ?? throw ValidationException::withMessages(['lyrics' => [__('The draft couldn’t be kept. It may be too large, or you may have too many drafts.')]]);

        return JSONResult::success([
            'data' => [SongLyricDraftResource::make($draft)],
        ]);
    }

    /**
     * Deletes the user's unsent lyrics of the song.
     *
     * @param Song $song
     *
     * @return JsonResponse
     */
    public function removeLyricsDraft(Song $song): JsonResponse
    {
        SongLyricDraft::discard(auth()->user(), $song);

        return JSONResult::success();
    }

    /**
     * Returns the lyrics in a TTML or LRC file without keeping them.
     *
     * @param ConvertSongLyricsRequest $request
     * @param Song                     $song
     * @param SongLyricsImporter       $importer
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function convertLyrics(ConvertSongLyricsRequest $request, Song $song, SongLyricsImporter $importer): JsonResponse
    {
        $rateLimitKey = 'song-lyrics-conversions:' . auth()->id();

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::LYRICS_CONVERSIONS_PER_HOUR)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateLimitKey), __('You’re reading lyrics files too quickly. Try again later.'));
        }

        RateLimiter::hit($rateLimitKey, 3600);
        $file = $request->file('file');

        try {
            $lyrics = $importer->parseFile((string) $file->get(), $file->getClientOriginalName(), $request->validated('language'));
        } catch (LyricsImportException $exception) {
            throw ValidationException::withMessages(['file' => [$exception->getMessage()]]);
        }

        return JSONResult::success([
            'data' => [['source' => 'user'] + SongLyricsDocument::fromLyrics($lyrics)],
        ]);
    }
}
