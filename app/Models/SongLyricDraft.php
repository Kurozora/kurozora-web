<?php

namespace App\Models;

use App\Support\SongLyricsDocument;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SongLyricDraft extends KModel
{
    // Table name
    const string TABLE_NAME = 'song_lyric_drafts';
    protected $table = self::TABLE_NAME;

    /**
     * The largest draft document kept, in kilobytes.
     *
     * @var int
     */
    const int MAX_DOCUMENT_SIZE = 512;

    /**
     * The most drafts a user keeps.
     *
     * @var int
     */
    const int MAX_DRAFTS_PER_USER = 50;

    /**
     * The days a draft is kept after it last changed.
     *
     * @var int
     */
    const int KEPT_DAYS = 90;

    /**
     * The attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'document' => 'array',
            'am_id' => 'integer',
        ];
    }

    /**
     * The user the draft belongs to.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The song the draft syncs.
     *
     * @return BelongsTo
     */
    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    /**
     * Keeps the user's unsent lyrics of the song.
     *
     * @param User     $user
     * @param Song     $song
     * @param mixed    $document
     * @param int|null $appleMusicID
     *
     * @return SongLyricDraft|null
     */
    public static function keep(User $user, Song $song, mixed $document, ?int $appleMusicID): ?SongLyricDraft
    {
        $draftDocument = SongLyricsDocument::draft($document);

        if ($draftDocument === null || strlen(json_encode($draftDocument, JSON_UNESCAPED_UNICODE) ?: '') > self::MAX_DOCUMENT_SIZE * 1024) {
            return null;
        }

        $draft = static::firstOrNew(['user_id' => $user->id, 'song_id' => $song->id]);

        if (!$draft->exists && static::where('user_id', '=', $user->id)->count() >= self::MAX_DRAFTS_PER_USER) {
            return null;
        }

        $draft->document = $draftDocument;
        $draft->am_id = $appleMusicID;
        $draft->touch();

        return $draft;
    }

    /**
     * Deletes the user's draft of the song.
     *
     * @param User $user
     * @param Song $song
     *
     * @return void
     */
    public static function discard(User $user, Song $song): void
    {
        static::where('user_id', '=', $user->id)
            ->where('song_id', '=', $song->id)
            ->delete();
    }
}
