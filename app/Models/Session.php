<?php

namespace App\Models;

use App\Rules\ValidateDeviceString;
use App\Rules\ValidatePlatformVersion;
use App\Traits\Model\HasSessionAttribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Session extends KModel
{
    use HasFactory,
        HasSessionAttribute;

    // Table name
    const string TABLE_NAME = 'sessions';
    protected $table = self::TABLE_NAME;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The data type of the primary key.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Perform any actions required after the model boots.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::deleting(function (Session $session) {
            $session->pushSubscriptions()->delete();
        });
    }

    /**
     * Returns the user that owns the session.
     *
     * @return BelongsTo
     */
    function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The session attribute of the personal access token.
     *
     * @return morphOne
     */
    public function sessionAttribute(): MorphOne
    {
        return $this->morphOne(SessionAttribute::class, 'model');
    }

    /**
     * Returns the push subscriptions the session turned on.
     *
     * @return HasMany
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'session_id');
    }

    /**
     * Returns the validation rules for validating platform fields.
     *
     * @return array
     */
    static function platformRules(): array
    {
        return [
            'platform'          => ['bail', 'required', new ValidateDeviceString],
            'platform_version'  => ['bail', 'required', new ValidatePlatformVersion],
            'device_vendor'     => ['bail', 'required', new ValidateDeviceString],
            'device_model'      => ['bail', 'required', new ValidateDeviceString]
        ];
    }
}
