<?php

namespace App\Models;

use App\Enums\ChapterKind;
use App\Enums\ContributionRisk;
use App\Support\ContributionField;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasPublicID;
use App\Traits\Model\HasTranslations;
use App\Traits\Model\TvRated;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;

class Chapter extends KModel
{
    use Contributable,
        HasFactory,
        HasPublicID,
        HasTranslations,
        SoftDeletes,
        TvRated;

    // Table name
    const string TABLE_NAME = 'chapters';
    protected $table = self::TABLE_NAME;

    // The gap left between sort indexes, so a chapter fits between two others.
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
            'number' => 'decimal:2',
            'kind' => 'integer',
            'sort_index' => 'integer',
            'page_count' => 'integer',
            'is_nsfw' => 'bool',
            'is_verified' => 'bool',
            'published_at' => 'date',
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

        static::creating(function (Chapter $chapter) {
            $chapter->sort_index ??= static::nextSortIndex($chapter->manga_id);

            if (!is_null($chapter->tv_rating_id) && !is_null($chapter->is_nsfw)) {
                return;
            }

            $manga = $chapter->relationLoaded('manga')
                ? $chapter->manga
                : $chapter->manga()->first(['tv_rating_id', 'is_nsfw']);

            if (!$manga) {
                return;
            }

            $chapter->tv_rating_id ??= $manga->tv_rating_id;
            $chapter->is_nsfw ??= $manga->is_nsfw;
        });
    }

    /**
     * The sort index after the manga's last chapter.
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
     * The manga the chapter belongs to.
     *
     * @return BelongsTo
     */
    public function manga(): BelongsTo
    {
        return $this->belongsTo(Manga::class)
            ->withoutGlobalScopes();
    }

    /**
     * The volume the chapter is collected in, if any.
     *
     * @return BelongsTo
     */
    public function volume(): BelongsTo
    {
        return $this->belongsTo(Volume::class)
            ->withoutGlobalScopes();
    }

    /**
     * Limit the query to chapters not in a volume that's still there.
     *
     * A deleted volume's chapters keep pointing at it, so restoring the volume brings them back into it.
     *
     * @param Builder $query
     *
     * @return void
     */
    public function scopeWithoutLiveVolume(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull($this->qualifyColumn('volume_id'))
            ->orWhereNotExists(fn ($volumes) => $volumes->from(Volume::TABLE_NAME)
                ->whereColumn(Volume::TABLE_NAME . '.id', $this->qualifyColumn('volume_id'))
                ->whereNull(Volume::TABLE_NAME . '.deleted_at')));
    }

    /**
     * The chapter's number as people read it, such as "10.5" or "Extra 2".
     *
     * @return Attribute
     */
    protected function numberLabel(): Attribute
    {
        return Attribute::get(fn () => $this->display_number ?? ($this->number === null ? null : (string) (float) $this->number));
    }

    /**
     * The chapter's name in lists, such as "Chapter 10.5" or "Extra".
     *
     * @return Attribute
     */
    protected function label(): Attribute
    {
        return Attribute::get(function () {
            $kind = $this->kind ?? ChapterKind::Regular;
            $number = $this->number_label;

            if ($number === null) {
                return ChapterKind::getDescription($kind);
            }

            return $kind === ChapterKind::Regular
                ? __('Chapter :x', ['x' => $number])
                : __(':x :y', ['x' => ChapterKind::getDescription($kind), 'y' => $number]);
        });
    }

    /**
     * The chapter's title, or its label when it has none.
     *
     * @return Attribute
     */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(fn () => filled($this->title) ? $this->title : $this->label);
    }

    /**
     * The column naming the manga a new chapter belongs to.
     *
     * @return string
     */
    public static function contributionParentKey(): string
    {
        return 'manga_id';
    }

    /**
     * The relation to the manga a new chapter belongs to.
     *
     * @return string
     */
    public static function contributionParentRelation(): string
    {
        return 'manga';
    }

    /**
     * The values a new chapter of the manga starts with.
     *
     * @param Model $manga
     *
     * @return array
     */
    public static function contributionCreateDefaults(Model $manga): array
    {
        return [
            'kind' => ChapterKind::Regular,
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
                ->help(__('The chapter’s own title, if it has one.'))
                ->rules(['nullable', 'string', 'max:255']),
            ContributionField::translation('synopsis', __('Synopsis'), ContributionRisk::Medium)
                ->help(__('What the chapter is about, without spoiling it.'))
                ->rules(['nullable', 'string', 'max:20000']),
            ContributionField::column('published_at', __('Published'), ContributionRisk::Medium)
                ->help(__('When it was first published, usually in a magazine.'))
                ->rules(['nullable', 'date_format:Y-m-d']),
            ContributionField::column('page_count', __('Page Count'), ContributionRisk::Medium)
                ->rules(['nullable', 'integer', 'min:1', 'max:65535']),
            ...ContributionField::audienceFields(),
            ContributionField::column('kind', __('Kind'), ContributionRisk::High)
                ->namesFrom(ChapterKind::class)
                ->help(__('Extras and specials usually have no number.'))
                ->rules(['required', 'integer', Rule::in(ChapterKind::getValues())]),
            ContributionField::column('number', __('Number'), ContributionRisk::High)
                ->normalizeUsing(fn (mixed $value) => is_numeric($value) ? number_format((float) $value, 2, '.', '') : null)
                ->displayUsing(fn (mixed $value) => is_numeric($value) ? (string) (float) $value : null)
                ->help(__('Its number in the whole series, like 10 or 10.5. Reading positions count against it.'))
                ->rules(fn (Chapter $chapter, array $newValues = []) => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:999999.99',
                    Rule::unique(self::TABLE_NAME, 'number')
                        ->where('manga_id', array_key_exists('manga_id', $newValues) && is_numeric($newValues['manga_id']) ? (int) $newValues['manga_id'] : $chapter->manga_id)
                        ->whereNull('deleted_at')
                        ->ignore($chapter->id),
                ]),
            ContributionField::column('display_number', __('Display Number'), ContributionRisk::High)
                ->help(__('How the number is printed when it isn’t a plain number, like Extra 2 or Part 3 Ch. 1.'))
                ->rules(['nullable', 'string', 'max:32']),
            ContributionField::column('volume_id', __('Volume'), ContributionRisk::High)
                ->displayUsing(fn (mixed $volumeID) => is_numeric($volumeID)
                    ? (Volume::withoutGlobalScopes()->with('translation')->find($volumeID)?->label ?? (string) $volumeID)
                    : null)
                ->help(__('The volume it’s collected in. Leave it empty until it is.'))
                ->rules(fn (Chapter $chapter, array $newValues = []) => [
                    'nullable',
                    'integer',
                    Rule::exists(Volume::TABLE_NAME, 'id')
                        ->where('manga_id', array_key_exists('manga_id', $newValues) && is_numeric($newValues['manga_id']) ? (int) $newValues['manga_id'] : $chapter->manga_id)
                        ->whereNull('deleted_at'),
                ]),
            ContributionField::column('sort_index', __('Order'), ContributionRisk::High)
                ->help(__('Where it goes among the manga’s chapters. Lower comes first.'))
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
