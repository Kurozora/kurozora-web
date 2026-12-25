<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TitleDuplicate extends KModel
{
    // Table name
    const string TABLE_NAME = 'title_duplicates';
    protected $table = self::TABLE_NAME;

    /**
     * The delete that named the duplicate.
     *
     * @return BelongsTo
     */
    public function contribution(): BelongsTo
    {
        return $this->belongsTo(Contribution::class);
    }

    /**
     * The title the deleted title duplicates.
     *
     * @return MorphTo
     */
    public function keeper(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The eager loads that bring a contribution's duplicates with their titles.
     *
     * @return array
     */
    public static function withKeepers(): array
    {
        return [
            'titleDuplicates.keeper' => fn (MorphTo $query) => $query->withoutGlobalScopes()->morphWith([
                Anime::class => ['translation'],
                Season::class => ['translation'],
                Episode::class => ['translation'],
                Volume::class => ['translation'],
                Chapter::class => ['translation'],
            ]),
        ];
    }
}
