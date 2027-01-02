<?php

namespace App\Traits\Model;

use App\Enums\ContributionRisk;
use App\Rules\ValidatePartialDate;
use App\Support\ContributionField;
use App\Support\PartialDate;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

trait HasPublishedDate
{
    /**
     * The date the entry was published, as far as it's known.
     *
     * @return Attribute
     */
    protected function publishedOn(): Attribute
    {
        return Attribute::get(fn () => PartialDate::fromParts($this->published_year, $this->published_month, $this->published_day));
    }

    /**
     * The names of the months by number.
     *
     * @return array
     */
    public static function publishedMonths(): array
    {
        return collect(range(1, 12))
            ->mapWithKeys(fn (int $month) => [$month => Carbon::create(PartialDate::LEAP_YEAR, $month)->translatedFormat('F')])
            ->all();
    }

    /**
     * The fields holding the year, month and day people can contribute to.
     *
     * @return ContributionField[]
     */
    protected static function publishedDateFields(): array
    {
        return [
            ContributionField::column('published_year', __('Published Year'), ContributionRisk::Medium)
                ->help(__('When it was first published in its country of origin.'))
                ->rules(fn (Model $entry) => ['nullable', 'integer', 'min:1', 'max:' . now()->addYears(5)->year, new ValidatePartialDate($entry, 'published', true)]),
            ContributionField::column('published_month', __('Published Month'), ContributionRisk::Medium)
                ->displayUsing(fn (mixed $month) => is_numeric($month) ? (static::publishedMonths()[(int) $month] ?? null) : null)
                ->rules(fn (Model $entry) => ['nullable', 'integer', 'min:1', 'max:12', new ValidatePartialDate($entry, 'published', true)]),
            ContributionField::column('published_day', __('Published Day'), ContributionRisk::Medium)
                ->rules(fn (Model $entry) => ['nullable', 'integer', 'min:1', 'max:31', new ValidatePartialDate($entry, 'published', true)]),
        ];
    }
}
