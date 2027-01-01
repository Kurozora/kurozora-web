<?php

namespace App\Support;

use App\Enums\UserLibraryKind;
use App\Models\UserLibrary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LibraryEdits
{
    /**
     * The number of seconds between two edits that count as made together.
     *
     * @var int MARGIN
     */
    const int MARGIN = 60;

    /**
     * The highest age of an edit in seconds.
     *
     * @var int MAXIMUM_AGE
     */
    const int MAXIMUM_AGE = 315360000;

    /**
     * Records when values of titles in a user's library were edited.
     *
     * @param int          $userID
     * @param string       $modelType
     * @param array        $modelIDs
     * @param array|string $values
     * @param Carbon|null  $editedAt
     *
     * @return void
     */
    public static function record(int $userID, string $modelType, array $modelIDs, array|string $values, ?Carbon $editedAt = null): void
    {
        $entries = UserLibrary::where('user_id', '=', $userID)
            ->where('trackable_type', '=', $modelType)
            ->whereIn('trackable_id', $modelIDs);

        self::write($entries, $values, $editedAt);
    }

    /**
     * Records when a value of every title of a library kind was edited.
     *
     * @param int      $userID
     * @param int|null $kind
     * @param string   $value
     *
     * @return void
     */
    public static function recordAll(int $userID, ?int $kind, string $value): void
    {
        $entries = UserLibrary::where('user_id', '=', $userID)
            ->when($kind !== null, fn (Builder $query) => UserLibraryKind::constrainMorph($query, $kind, 'trackable_type', 'trackable_id'));

        self::write($entries, $value);
    }

    /**
     * Returns the moment after which another edit counts as newer.
     *
     * @param Carbon $editedAt
     *
     * @return Carbon
     */
    public static function deadline(Carbon $editedAt): Carbon
    {
        return $editedAt->copy()->addSeconds(self::MARGIN);
    }

    /**
     * Writes the moment of an edit to library entries.
     *
     * @param Builder      $entries
     * @param array|string $values
     * @param Carbon|null  $editedAt
     *
     * @return void
     */
    private static function write(Builder $entries, array|string $values, ?Carbon $editedAt = null): void
    {
        $editTime = ($editedAt ?? now())->getTimestampMs();
        $editTimes = collect($values)
            ->map(fn (string $value) => "'$.$value', $editTime")
            ->implode(', ');

        $entries->update([
            'edit_times' => DB::raw("JSON_SET(COALESCE(edit_times, JSON_OBJECT()), $editTimes)"),
            'updated_at' => now()->format('Y-m-d H:i:s.u'),
        ]);
    }
}
