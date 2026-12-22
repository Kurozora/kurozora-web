<?php

namespace App\Models;

use App\Enums\ChangeOperation;
use App\Enums\Language;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SongLyric extends KModel
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'song_lyrics';
    protected $table = self::TABLE_NAME;

    /**
     * Keeps the song's search record in step with its approved lyrics.
     *
     * @return void
     */
    protected static function booted(): void
    {
        $refreshSong = fn (SongLyric $lyric) => Song::withoutGlobalScopes()
            ->where('id', '=', $lyric->song_id)
            ->searchable();

        static::saved(function (SongLyric $lyric) use ($refreshSong) {
            if ($lyric->wasChanged('status') || ($lyric->wasRecentlyCreated && $lyric->status === 'approved')) {
                $refreshSong($lyric);
            }
        });

        static::deleted(function (SongLyric $lyric) use ($refreshSong) {
            if ($lyric->status === 'approved') {
                $refreshSong($lyric);
            }
        });

        static::restored(function (SongLyric $lyric) use ($refreshSong) {
            if ($lyric->status === 'approved') {
                $refreshSong($lyric);
            }
        });
    }

    /**
     * The attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'agents' => 'array',
            'leading_silence_ms' => 'integer',
            'lyric_offset_ms' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * The song the lyrics belong to.
     *
     * @return BelongsTo
     */
    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    /**
     * The user who submitted the lyrics.
     *
     * @return BelongsTo
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * The lines that make up the lyrics, across all tracks.
     *
     * @return HasMany
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SongLyricLine::class)
            ->orderBy('position');
    }

    /**
     * Whether the user added the lyrics for a change that isn't applied yet.
     *
     * @param User|null $user
     *
     * @return bool
     */
    public function isStagedBy(?User $user): bool
    {
        return $user !== null && $this->status === 'pending' && $this->source === 'user' && $this->submitted_by === $user->id;
    }

    /**
     * Whether a change waiting for review shows or hides the lyrics.
     *
     * @return bool
     */
    public function isAwaitingReview(): bool
    {
        return ContributionChange::awaitingReview()
            ->where('field', '=', 'synced_lyrics')
            ->where(fn ($query) => $query->where('new_value->song_lyric_id', '=', $this->id)->orWhere('old_value->song_lyric_id', '=', $this->id))
            ->exists();
    }

    /**
     * The summary of lyrics as people read it.
     *
     * @param string      $language
     * @param string      $timing
     * @param string|null $source
     * @param int         $lineCount
     *
     * @return string
     */
    public static function summaryOf(string $language, string $timing, ?string $source, int $lineCount): string
    {
        return collect([
            Language::fromCode(explode('-', $language)[0])?->name ?? strtoupper($language),
            match ($timing) {
                'word' => __('Word by word'),
                'line' => __('Line by line'),
                default => __('Not synced'),
            },
            match ($source) {
                'apple' => 'Apple Music',
                'lrclib' => 'LRCLIB',
                default => __('Submitted'),
            },
            trans_choice('{1} 1 line|[2,*] :count lines', $lineCount),
        ])->implode(' · ');
    }

    /**
     * The summary and text of each of the lyrics with the IDs, in order.
     *
     * @param int[] $lyricIDs
     *
     * @return string[]
     */
    public static function presentations(array $lyricIDs): array
    {
        $lyrics = self::withTrashed()
            ->whereKey($lyricIDs)
            ->with(['lines' => fn ($query) => $query->where('kind', '=', 'original')->select(['id', 'song_lyric_id', 'position', 'text'])])
            ->get()
            ->keyBy('id');

        return array_map(function (int $lyricID) use ($lyrics) {
            $lyric = $lyrics->get($lyricID);

            if ($lyric === null) {
                return __('Lyrics that are no longer kept');
            }

            return self::summaryOf($lyric->language, $lyric->timing, $lyric->source, $lyric->lines->count())
                . "\n\n" . $lyric->lines->pluck('text')->implode("\n");
        }, $lyricIDs);
    }

    /**
     * Shows or hides the song's lyrics for a contribution and returns them as applied.
     *
     * @param Song  $song
     * @param int   $operation
     * @param array $entry
     *
     * @return array
     */
    public static function applyContributionEntry(Song $song, int $operation, array $entry): array
    {
        $lyric = self::withTrashed()
            ->where('song_id', '=', $song->id)
            ->find((int) ($entry['song_lyric_id'] ?? 0));

        if ($lyric === null) {
            return $entry;
        }

        if ($operation === ChangeOperation::Add) {
            if ($lyric->trashed()) {
                $lyric->restore();
            }

            $lyric->status = 'approved';
        } else if ($operation === ChangeOperation::Remove) {
            $lyric->status = 'rejected';
        }

        if ($lyric->isDirty()) {
            $lyric->save();
        }

        return ['song_lyric_id' => $lyric->id];
    }
}
