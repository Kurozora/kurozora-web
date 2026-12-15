<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;

class TitleMerge extends KModel
{
    // Table name
    const string TABLE_NAME = 'title_merges';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'moves' => 'array',
            'applied_at' => 'datetime',
            'undone_at' => 'datetime',
        ];
    }

    /**
     * The contribution that asked for the merge.
     *
     * @return BelongsTo
     */
    public function contribution(): BelongsTo
    {
        return $this->belongsTo(Contribution::class);
    }

    /**
     * The title merged away.
     *
     * @return Model|null
     */
    public function duplicate(): ?Model
    {
        return $this->title($this->duplicate_id);
    }

    /**
     * The title that stays.
     *
     * @return Model|null
     */
    public function keeper(): ?Model
    {
        return $this->title($this->keeper_id);
    }

    /**
     * The title of the merge's kind with the given ID.
     *
     * @param int $titleID
     *
     * @return Model|null
     */
    private function title(int $titleID): ?Model
    {
        $titleClass = Relation::getMorphedModel($this->model_type) ?? $this->model_type;

        return $titleClass::withoutGlobalScopes()->find($titleID);
    }
}
