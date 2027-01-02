<?php

namespace App\Models;

use App\Enums\ChapterKind;
use App\Enums\ContributionRisk;
use App\Support\ContributionField;
use App\Traits\Model\Contributable;
use App\Traits\Model\HasPublicID;
use App\Traits\Model\HasPublishedDate;
use App\Traits\Model\HasReadingPosition;
use App\Traits\Model\HasTranslations;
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
        HasPublishedDate,
        HasReadingPosition,
        HasTranslations,
        SoftDeletes;

    // Table name
    const string TABLE_NAME = 'chapters';
    protected $table = self::TABLE_NAME;

    /**
     * Translatable attributes.
     *
     * @var array
     */
    public array $translatedAttributes = [
        'title',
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
            'page_start' => 'integer',
            'page_end' => 'integer',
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
            $chapter->takeReadingPosition();
        });
    }

    /**
     * The column naming the manga a chapter has a position in.
     *
     * @return string
     */
    protected static function readingListKey(): string
    {
        return 'manga_id';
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
     * Limit the query to chapters without a live volume.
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
     * The title of the chapter, in Japanese until it's translated.
     *
     * @return Attribute
     */
    protected function title(): Attribute
    {
        return Attribute::get(fn (?string $title) => $title ?? $this->original_title);
    }

    /**
     * The number of pages in the chapter.
     *
     * @return Attribute
     */
    protected function pageCount(): Attribute
    {
        return Attribute::get(fn () => $this->page_start === null || $this->page_end === null ? null : $this->page_end - $this->page_start + 1);
    }

    /**
     * The chapter's name in lists.
     *
     * @return Attribute
     */
    protected function name(): Attribute
    {
        return Attribute::get(function () {
            $kind = $this->kind ?? ChapterKind::Regular;

            if ($this->number === null) {
                return ChapterKind::getDescription($kind);
            }

            return $kind === ChapterKind::Regular
                ? __('Chapter :x', ['x' => $this->number])
                : __(':x :y', ['x' => ChapterKind::getDescription($kind), 'y' => $this->number]);
        });
    }

    /**
     * The chapter's title, or its name in lists when it has none.
     *
     * @return Attribute
     */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(fn () => filled($this->title) ? $this->title : $this->name);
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
            ContributionField::column('original_title', __('Original Title'), ContributionRisk::Medium)
                ->help(__('The title as it was first printed.'))
                ->rules(['nullable', 'string', 'max:280']),
            ...self::publishedDateFields(),
            ContributionField::column('page_start', __('First Page'), ContributionRisk::Medium)
                ->help(__('The page of the magazine or book it starts on.'))
                ->rules(['nullable', 'integer', 'min:1', 'max:65535']),
            ContributionField::column('page_end', __('Last Page'), ContributionRisk::Medium)
                ->help(__('The page of the magazine or book it ends on.'))
                ->rules(fn (Chapter $chapter, array $newValues = []) => [
                    'nullable',
                    'integer',
                    'min:' . max(1, (int) (array_key_exists('page_start', $newValues) ? $newValues['page_start'] : $chapter->page_start)),
                    'max:65535',
                ]),
            ContributionField::column('kind', __('Kind'), ContributionRisk::High)
                ->namesFrom(ChapterKind::class)
                ->help(__('Extras and specials usually have no number.'))
                ->rules(['required', 'integer', Rule::in(ChapterKind::getValues())]),
            ContributionField::column('number', __('Number'), ContributionRisk::High)
                ->help(__('Its number in the whole series. Leave it empty when it has none.'))
                ->rules(fn (Chapter $chapter, array $newValues = []) => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:65535',
                    Rule::unique(self::TABLE_NAME, 'number')
                        ->where('manga_id', array_key_exists('manga_id', $newValues) && is_numeric($newValues['manga_id']) ? (int) $newValues['manga_id'] : $chapter->manga_id)
                        ->whereNull('deleted_at')
                        ->ignore($chapter->id),
                ]),
            ContributionField::column('volume_id', __('Volume'), ContributionRisk::High)
                ->displayUsing(fn (mixed $volumeID) => is_numeric($volumeID)
                    ? (Volume::withoutGlobalScopes()->find($volumeID)?->name ?? (string) $volumeID)
                    : null)
                ->help(__('The volume it’s collected in. Leave it empty until it is.'))
                ->rules(fn (Chapter $chapter, array $newValues = []) => [
                    'nullable',
                    'integer',
                    Rule::exists(Volume::TABLE_NAME, 'id')
                        ->where('manga_id', array_key_exists('manga_id', $newValues) && is_numeric($newValues['manga_id']) ? (int) $newValues['manga_id'] : $chapter->manga_id)
                        ->whereNull('deleted_at'),
                ]),
            ContributionField::column('number_total', __('Order'), ContributionRisk::High)
                ->help(__('Where it goes among the manga’s chapters. Lower comes first.'))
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
