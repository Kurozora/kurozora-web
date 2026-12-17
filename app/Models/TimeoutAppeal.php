<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeoutAppeal extends KModel
{
    // Table name
    const string TABLE_NAME = 'timeout_appeals';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    /**
     * Returns the timeout being appealed.
     *
     * @return BelongsTo
     */
    public function timeout(): BelongsTo
    {
        return $this->belongsTo(Timeout::class);
    }

    /**
     * Returns the staff member who answered the appeal.
     *
     * @return BelongsTo
     */
    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by_id');
    }
}
