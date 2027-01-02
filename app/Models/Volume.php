<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Enums\VolumeKind;
use App\Support\ContributionField;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasPublicID;
use App\Traits\Model\HasPublishedDate;
use App\Traits\Model\HasReadingPosition;
use App\Traits\Model\HasTranslations;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Volume extends KModel implements HasMedia
{
    use Contributable,
        HasFactory,
        HasPublicID,
        HasPublishedDate,
        HasReadingPosition,
        HasTranslations,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'volumes';
    protected $table = self::TABLE_NAME;

    /**
     * Relations touched when a volume changes.
     *
     * @var string[]
     */
    protected $touches = ['manga'];

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'title',
        'synopsis',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'number_total' => 'integer',
            'kind' => 'integer',
            'page_count' => 'integer',
        ];
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Volume $volume) {
            if ($volume->manga_edition_id === null) {
                $volume->manga_edition_id = MangaEdition::longestOrCreate((int) $volume->manga_id)->id;
            } else {
                $volume->manga_id ??= MangaEdition::withoutGlobalScopes()->whereKey($volume->manga_edition_id)->value('manga_id');
            }

            $volume->takeReadingPosition();
        });

        static::updating(function (Volume $volume) {
            if ($volume->isDirty('manga_id') && !$volume->isDirty('manga_edition_id')) {
                $volume->manga_edition_id = MangaEdition::longestOrCreate((int) $volume->manga_id)->id;
                $volume->number_total = static::nextNumberTotal($volume->manga_edition_id);
            }
        });

        static::created(function (Volume $volume) {
            MangaEdition::recountVolumes($volume->manga_edition_id);
        });

        static::updated(function (Volume $volume) {
            if ($volume->wasChanged('manga_edition_id')) {
                MangaEdition::recountVolumes($volume->getOriginal('manga_edition_id'));
                MangaEdition::recountVolumes($volume->manga_edition_id);
            }
        });

        static::deleted(function (Volume $volume) {
            MangaEdition::recountVolumes($volume->manga_edition_id);
        });

        static::restored(function (Volume $volume) {
            MangaEdition::recountVolumes($volume->manga_edition_id);
        });
    }

    /**
     * The query of the live volumes in the manga's longest edition.
     *
     * @param int $mangaID
     *
     * @return EloquentBuilder
     */
    public static function ofLongestEdition(int $mangaID): EloquentBuilder
    {
        return static::withoutGlobalScopes()
            ->where(self::TABLE_NAME . '.manga_edition_id', '=', MangaEdition::longestOf($mangaID)->select('id'))
            ->whereNull(self::TABLE_NAME . '.deleted_at');
    }

    /**
     * The column naming the edition a volume has a position in.
     *
     * @return string
     */
    protected static function readingListKey(): string
    {
        return 'manga_edition_id';
    }

    /**
     * Registers the media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollection::Poster)
            ->singleFile();
    }

    /**
     * The manga the volume belongs to.
     *
     * @return BelongsTo
     */
    public function manga(): BelongsTo
    {
        return $this->belongsTo(Manga::class)
            ->withoutGlobalScopes();
    }

    /**
     * The edition the volume belongs to.
     *
     * @return BelongsTo
     */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(MangaEdition::class, 'manga_edition_id');
    }

    /**
     * The chapters collected in the volume, in reading order.
     *
     * @return HasMany
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)
            ->withoutGlobalScopes()
            ->orderBy('number_total');
    }

    /**
     * The volume's number as it's printed.
     *
     * @return Attribute
     */
    protected function numberLabel(): Attribute
    {
        return Attribute::get(fn () => $this->label ?? ($this->number === null ? null : (string) $this->number));
    }

    /**
     * The volume's name in lists.
     *
     * @return Attribute
     */
    protected function name(): Attribute
    {
        return Attribute::get(function () {
            $number = $this->number_label;

            if ($number === null) {
                return VolumeKind::getDescription($this->kind ?? VolumeKind::Regular);
            }

            return match ($this->kind ?? VolumeKind::Regular) {
                VolumeKind::Special => __('Special Volume :x', ['x' => $number]),
                VolumeKind::Season => __('Season :x', ['x' => $number]),
                default => __('Volume :x', ['x' => $number]),
            };
        });
    }

    /**
     * The volume's title, or its name in lists when it has none.
     *
     * @return Attribute
     */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(fn () => filled($this->title) ? $this->title : $this->name);
    }

    /**
     * The column naming the manga a new volume belongs to.
     *
     * @return string
     */
    public static function contributionParentKey(): string
    {
        return 'manga_id';
    }

    /**
     * The relation to the manga a new volume belongs to.
     *
     * @return string
     */
    public static function contributionParentRelation(): string
    {
        return 'manga';
    }

    /**
     * The values a new volume of the manga starts with.
     *
     * @param Model $manga
     *
     * @return array
     */
    public static function contributionCreateDefaults(Model $manga): array
    {
        return [
            'kind' => VolumeKind::Regular,
        ];
    }

    /**
     * The fields people can contribute to.
     *
     * @return ContributionField[]
     */
    public static function contributionFields(): array
    {
        return [
            ContributionField::translation('title', __('Title'), ContributionRisk::Medium)
                ->help(__('The volume’s own title, if it has one.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Medium)
                ->help(__('What the volume is about, without spoiling it.'))
                ->rules(['nullable', 'string', 'max:20000']),
            ...self::publishedDateFields(),
            ContributionField::column('page_count', __('Page Count'), ContributionRisk::Medium)
                ->rules(['nullable', 'integer', 'min:1', 'max:65535']),
            ContributionField::column('isbn', __('ISBN'), ContributionRisk::Medium)
                ->normalizeUsing(fn (mixed $value) => is_string($value) && trim($value) !== '' ? preg_replace('/[^0-9X]/', '', strtoupper($value)) : (is_null($value) || $value === '' ? null : $value))
                ->help(__('The ISBN-13 of the original edition, digits only.'))
                ->rules(['nullable', 'string', 'regex:/^97[89][0-9]{10}$/']),
            ContributionField::column('kind', __('Kind'), ContributionRisk::High)
                ->namesFrom(VolumeKind::class)
                ->help(__('Specials are volumes outside the numbering. Seasons group a webtoon’s chapters.'))
                ->rules(['required', 'integer', Rule::in(VolumeKind::getValues())]),
            ContributionField::column('number', __('Number'), ContributionRisk::High)
                ->help(__('Its number among the volumes of its edition.'))
                ->rules(fn (Volume $volume, array $newValues = []) => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:65535',
                    Rule::unique(self::TABLE_NAME, 'number')
                        ->where('manga_edition_id', self::submittedEditionID($volume, $newValues))
                        ->where('kind', array_key_exists('kind', $newValues) && is_numeric($newValues['kind']) ? (int) $newValues['kind'] : ($volume->kind ?? VolumeKind::Regular))
                        ->whereNull('deleted_at')
                        ->ignore($volume->id),
                ]),
            ContributionField::column('label', __('Display Number'), ContributionRisk::High)
                ->help(__('How the number is printed when it isn’t a plain number, like SP or 10.5.'))
                ->rules(['nullable', 'string', 'max:100']),
            ContributionField::column('number_total', __('Order'), ContributionRisk::High)
                ->help(__('Where it goes among the volumes of its edition. Lower comes first.'))
                ->rules(['required', 'integer', 'min:0', 'max:16777215']),
            ContributionField::column('manga_id', __('Manga'), ContributionRisk::High)
                ->displayUsing(fn (mixed $mangaID) => is_numeric($mangaID)
                    ? (Manga::withoutGlobalScopes()->with('translation')->find($mangaID)?->title ?? (string) $mangaID)
                    : (string) $mangaID)
                ->rules([
                    'required',
                    'integer',
                    Rule::exists(Manga::TABLE_NAME, 'id')->whereNull('deleted_at'),
                ]),
            ContributionField::imageList(MediaCollection::Poster, __('Cover'), ContributionRisk::High, true),
        ];
    }

    /**
     * The edition the volume is in once the submitted values are saved.
     *
     * @param Volume $volume
     * @param array  $newValues
     *
     * @return int|null
     */
    private static function submittedEditionID(Volume $volume, array $newValues): ?int
    {
        $mangaID = is_numeric($newValues['manga_id'] ?? null) ? (int) $newValues['manga_id'] : $volume->manga_id;

        if ($volume->manga_edition_id !== null && $mangaID === $volume->manga_id) {
            return $volume->manga_edition_id;
        }

        return $mangaID === null ? null : MangaEdition::longestOf($mangaID)->value('id');
    }

    /**
     * Retrieve the model for a bound value.
     *
     * @param Model|\Illuminate\Database\Eloquent\Relations\Relation $query
     * @param mixed                                                  $value
     * @param string|null                                            $field
     *
     * @return Builder
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): Builder
    {
        return $this->withoutGlobalScopesExceptSoftDeletes(parent::resolveRouteBindingQuery($query, $value, $field));
    }
}
