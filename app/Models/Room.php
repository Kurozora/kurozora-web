<?php

namespace App\Models;

use App\Enums\RoomAccess;
use App\Enums\RoomRemote;
use App\Traits\Model\HasPublicID;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends KModel
{
    use HasPublicID;

    // Table name
    const string TABLE_NAME = 'rooms';
    protected $table = self::TABLE_NAME;

    /**
     * The number of days a room is kept after someone last joined it.
     */
    const int KEPT_DAYS = 30;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'access' => RoomAccess::class,
            'remote' => RoomRemote::class,
            'is_locked' => 'bool',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * The owner of the room.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The episode people watch in the room.
     *
     * @return BelongsTo
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }

    /**
     * The people removed from the room.
     *
     * @return HasMany
     */
    public function removals(): HasMany
    {
        return $this->hasMany(RoomRemoval::class);
    }

    /**
     * Eloquent builder scope that limits the query to open rooms.
     *
     * @param Builder $query
     *
     * @return void
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * Eloquent builder scope that limits the query to rooms nobody used in a while.
     *
     * @param Builder $query
     *
     * @return void
     */
    public function scopeStale(Builder $query): void
    {
        $query->where('updated_at', '<', now()->subDays(self::KEPT_DAYS));
    }

    /**
     * Starts a room for an episode or returns the user's open room with the same options.
     *
     * @param User  $user
     * @param array $attributes
     *
     * @return Room
     */
    public static function start(User $user, array $attributes): Room
    {
        $options = [
            'episode_id' => Episode::firstWhere('public_id', '=', $attributes['episode_id'])->id,
            'access' => (int) $attributes['access'],
            'remote' => (int) $attributes['remote'],
            'is_locked' => false,
        ];
        $room = $user->rooms()->open()->where($options)->latest('id')->first() ?? $user->rooms()->make($options);
        $room->touch();

        return $room;
    }

    /**
     * The name of the room.
     *
     * @return string
     */
    public function name(): string
    {
        return __(':x’s Room', ['x' => $this->user->username]);
    }

    /**
     * The season and number of the episode people watch.
     *
     * @return string
     */
    public function episodeLabel(): string
    {
        return collect([
            $this->episode->season === null ? null : __('Season :x', ['x' => $this->episode->season->number]),
            __('Episode :x', ['x' => $this->episode->number]),
        ])->filter()->join(', ');
    }

    /**
     * Returns the public ID of the room a link leads to.
     *
     * @param string|null $link
     *
     * @return string|null
     */
    public static function publicIDFromLink(?string $link): ?string
    {
        return preg_match('/^' . static::linkPattern() . '$/', (string) $link, $match) === 1 ? $match[1] : null;
    }

    /**
     * Separates the room link at the end of a text from the text.
     *
     * @param string $text
     *
     * @return array
     */
    public static function splitLink(string $text): array
    {
        return preg_match('/(?:^|\s)' . static::linkPattern() . '\/?\s*$/', $text, $match) === 1
            ? [rtrim(substr($text, 0, -strlen($match[0]))), $match[1]]
            : [$text, null];
    }

    /**
     * The pattern links to rooms have.
     *
     * @return string
     */
    private static function linkPattern(): string
    {
        return preg_quote(route('rooms.index') . '/', '/') . '([\w-]{16})';
    }

    /**
     * The name of the room's channel.
     *
     * @return string
     */
    public function channelName(): string
    {
        return 'private-rooms.' . $this->public_id;
    }

    /**
     * The relations the room's page and resource need.
     *
     * @return array
     */
    public static function eagerLoads(): array
    {
        return ['user.media', 'episode.translations', 'episode.media', 'episode.season.anime' => fn ($query) => $query->with(['translations', 'media'])];
    }
}
