<?php

namespace App\Models;

use App\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AppStoreEvent extends KModel
{
    // Table name
    const string TABLE_NAME = 'app_store_events';
    protected $table = self::TABLE_NAME;

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'locales' => AsArrayObject::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'publishes_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * The media the event promotes.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The user who created the event.
     *
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The address of the event in App Store Connect.
     *
     * @return string|null
     */
    public function ascEventURL(): ?string
    {
        if (empty($this->asc_event_id)) {
            return null;
        }

        return 'https://appstoreconnect.apple.com/apps/' . config('services.apple.connect.app_id') . '/appstore/appevents/' . $this->asc_event_id;
    }
}
