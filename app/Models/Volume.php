<?php

namespace App\Models;

use App\Enums\ContributionRisk;
use App\Enums\MediaCollection;
use App\Enums\VolumeKind;
use App\Support\ContributionField;
use App\Traits\InteractsWithMediaExtension;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasPublicID;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\TvRated;
use Illuminate\Contracts\Database\Eloquent\Builder;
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
        HasTranslations,
        InteractsWithMedia,
        InteractsWithMediaExtension,
        SoftDeletes,
        TvRated;

    // Table name
    const string TABLE_NAME = 'volumes';
    protected $table = self::TABLE_NAME;

    /**
     * Relations touched when a volume changes, keeping parent ETags fresh.
     *
     * @var string[]
     */
    protected $touches = ['manga'];

    // The gap left between sort indexes, so an entry fits between two others.
    const int SORT_INDEX_STEP = 10;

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
            'kind' => 'integer',
            'sort_index' => 'integer',
            'page_count' => 'integer',
            'is_nsfw' => 'bool',
            'is_verified' => 'bool',
            'released_at' => 'date',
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
            $volume->sort_index ??= static::nextSortIndex($volume->manga_id);

            if (!is_null($volume->tv_rating_id) && !is_null($volume->is_nsfw)) {
                return;
            }

            $manga = $volume->relationLoaded('manga')
                ? $volume->manga
                : $volume->manga()->first(['tv_rating_id', 'is_nsfw']);

            if (!$manga) {
                return;
            }

            $volume->tv_rating_id ??= $manga->tv_rating_id;
            $volume->is_nsfw ??= $manga->is_nsfw;
        });
    }

    /**
     * The sort index after the manga's last volume.
     *
     * @param int|null $mangaID
     *
     * @return int
     */
    public static function nextSortIndex(?int $mangaID): int
    {
        $lastSortIndex = static::withoutGlobalScopes()
            ->where('manga_id', '=', $mangaID)
            ->whereNull('deleted_at')
            ->max('sort_index');

        return min(4294967295, (int) $lastSortIndex + self::SORT_INDEX_STEP);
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
     * The chapters collected in the volume, in reading order.
     *
     * @return HasMany
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)
            ->withoutGlobalScopes()
            ->orderBy('sort_index');
    }

    /**
     * The volume's number as people read it, such as "3" or "SP".
     *
     * @return Attribute
     */
    protected function numberLabel(): Attribute
    {
        return Attribute::get(fn () => $this->display_number ?? ($this->number === null ? null : (string) $this->number));
    }

    /**
     * The volume's name in lists, such as "Volume 3" or "Season 2".
     *
     * @return Attribute
     */
    protected function label(): Attribute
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
     * The volume's title, or its label when it has none.
     *
     * @return Attribute
     */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(fn () => filled($this->title) ? $this->title : $this->label);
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
            'is_verified' => false,
            'tv_rating_id' => $manga->getAttribute('tv_rating_id'),
            'is_nsfw' => (bool) $manga->getAttribute('is_nsfw'),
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
            ContributionField::column('released_at', __('Released'), ContributionRisk::Medium)
                ->help(__('When it went on sale in its country of origin.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ContributionField::column('page_count', __('Page Count'), ContributionRisk::Medium)
                ->rules(['nullable', 'integer', 'min:1', 'max:65535']),
            ContributionField::column('isbn', __('ISBN'), ContributionRisk::Medium)
                ->normalizeUsing(fn (mixed $value) => is_string($value) && trim($value) !== '' ? preg_replace('/[^0-9X]/', '', strtoupper($value)) : (is_null($value) || $value === '' ? null : $value))
                ->help(__('The ISBN-13 of the original edition, digits only.'))
                ->rules(['nullable', 'string', 'regex:/^97[89][0-9]{10}$/']),
            ...ContributionField::audienceFields(),
            ContributionField::column('kind', __('Kind'), ContributionRisk::High)
                ->namesFrom(VolumeKind::class)
                ->help(__('Specials are volumes outside the numbering. Seasons group a webtoon’s chapters.'))
                ->rules(['required', 'integer', Rule::in(VolumeKind::getValues())]),
            ContributionField::column('number', __('Number'), ContributionRisk::High)
                ->help(__('Its number among the manga’s volumes. Chapter positions count against it.'))
                ->rules(fn (Volume $volume, array $newValues = []) => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:65535',
                    Rule::unique(self::TABLE_NAME, 'number')
                        ->where('manga_id', array_key_exists('manga_id', $newValues) && is_numeric($newValues['manga_id']) ? (int) $newValues['manga_id'] : $volume->manga_id)
                        ->where('kind', array_key_exists('kind', $newValues) && is_numeric($newValues['kind']) ? (int) $newValues['kind'] : ($volume->kind ?? VolumeKind::Regular))
                        ->whereNull('deleted_at')
                        ->ignore($volume->id),
                ]),
            ContributionField::column('display_number', __('Display Number'), ContributionRisk::High)
                ->help(__('How the number is printed when it isn’t a plain number, like SP or 10.5.'))
                ->rules(['nullable', 'string', 'max:32']),
            ContributionField::column('sort_index', __('Order'), ContributionRisk::High)
                ->help(__('Where it goes among the manga’s volumes. Lower comes first.'))
                ->rules(['required', 'integer', 'min:0', 'max:4294967295']),
            ContributionField::column('manga_id', __('Manga'), ContributionRisk::High)
                ->displayUsing(fn (mixed $mangaID) => is_numeric($mangaID)
                    ? (Manga::withoutGlobalScopes()->with('translation')->find($mangaID)?->title ?? (string) $mangaID)
                    : (string) $mangaID)
                ->rules([
                    'required',
                    'integer',
                    Rule::exists(Manga::TABLE_NAME, 'id')->whereNull('deleted_at'),
                ]),
            ContributionField::column('is_verified', __('Verified'), ContributionRisk::High)
                ->help(__('Its details were checked and are correct.'))
                ->rules(['required', 'boolean']),
            ContributionField::imageList(MediaCollection::Poster, __('Cover'), ContributionRisk::High, true),
        ];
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
