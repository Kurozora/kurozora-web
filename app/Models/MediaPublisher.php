<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\LanguageSupportType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaPublisher extends MorphPivot
{
    use SoftDeletes;

    // Table name
    const string TABLE_NAME = 'media_publishers';
    protected $table = self::TABLE_NAME;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::created(fn (MediaPublisher $mediaPublisher) => $mediaPublisher->linkStudio());
        static::restored(fn (MediaPublisher $mediaPublisher) => $mediaPublisher->linkStudio());
        static::deleted(fn (MediaPublisher $mediaPublisher) => $mediaPublisher->unlinkStudio());
    }

    /**
     * Mark the studio as a publisher of the title and the title as published in the language.
     *
     * @return void
     */
    protected function linkStudio(): void
    {
        $title = ['model_type' => $this->model_type, 'model_id' => $this->model_id];
        $mediaStudio = MediaStudio::withTrashed()->firstOrNew($title + ['studio_id' => $this->studio_id]);

        if (!$mediaStudio->exists || $mediaStudio->trashed()) {
            $mediaStudio->fill(array_fill_keys(MediaStudio::ROLE_FLAGS, false));
        }

        $mediaStudio->is_publisher = true;
        $mediaStudio->trashed() ? $mediaStudio->restore() : $mediaStudio->save();

        $mediaLanguage = MediaLanguage::withTrashed()->firstOrCreate($title + [
            'language_id' => $this->language_id,
            'type' => LanguageSupportType::Text,
        ]);

        if ($mediaLanguage->trashed()) {
            $mediaLanguage->restore();
        }
    }

    /**
     * Take the publisher role from the studio once it publishes the title in no language.
     *
     * @return void
     */
    protected function unlinkStudio(): void
    {
        $title = ['model_type' => $this->model_type, 'model_id' => $this->model_id, 'studio_id' => $this->studio_id];
        $mediaStudio = MediaStudio::where($title)->first();

        if ($mediaStudio === null || self::where($title)->exists()) {
            return;
        }

        $mediaStudio->is_publisher = false;
        $mediaStudio->save();

        if (array_filter($mediaStudio->only(MediaStudio::ROLE_FLAGS)) === []) {
            $mediaStudio->delete();
        }
    }

    /**
     * Returns the title in the media publisher.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The studio belonging to the media publisher.
     *
     * @return BelongsTo
     */
    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class);
    }

    /**
     * The language belonging to the media publisher.
     *
     * @return Attribute
     */
    protected function language(): Attribute
    {
        return Attribute::get(fn () => Language::coerce((int) $this->language_id));
    }
}
