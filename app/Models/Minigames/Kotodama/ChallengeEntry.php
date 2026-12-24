<?php

namespace App\Models\Minigames\Kotodama;

use App\Models\KModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeEntry extends KModel
{
    // Table name
    const string TABLE_NAME = 'kotodama_challenge_entries';
    protected $table = self::TABLE_NAME;

    // Append-only.
    const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Returns the challenge this entry belongs to.
     *
     * @return BelongsTo
     */
    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'challenge_id');
    }

    /**
     * Returns the game played for the challenge.
     *
     * @return BelongsTo
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class, 'game_id');
    }
}
