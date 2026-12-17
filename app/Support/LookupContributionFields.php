<?php

namespace App\Support;

use App\Enums\ContributionRisk;
use App\Models\PreviousSlug;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class LookupContributionFields
{
    /**
     * The slug of a lookup.
     *
     * @param string $table
     * @param string $takenMessage
     *
     * @return ContributionField
     */
    public static function slug(string $table, string $takenMessage): ContributionField
    {
        return ContributionField::column('slug', __('Slug'), ContributionRisk::High)
            ->help(__('Lowercase letters, numbers and dashes.'))
            ->rules(fn (Model $entry) => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($table, 'slug')->ignore($entry->getKey()),
                function (string $attribute, mixed $value, Closure $fail) use ($entry, $takenMessage) {
                    if (PreviousSlug::isTakenByAnother($entry, (string) $value)) {
                        $fail($takenMessage);
                    }
                },
            ]);
    }

    /**
     * The name of a lookup, unique among the live ones.
     *
     * @param string $table
     * @param bool   $isSoftDeleted
     * @param string $column
     *
     * @return ContributionField
     */
    public static function uniqueName(string $table, bool $isSoftDeleted, string $column = 'name'): ContributionField
    {
        return ContributionField::column($column, __('Name'), ContributionRisk::Medium)
            ->rules(fn (Model $entry) => [
                'required',
                'string',
                'max:255',
                $isSoftDeleted
                    ? Rule::unique($table, $column)->whereNull('deleted_at')->ignore($entry->getKey())
                    : Rule::unique($table, $column)->ignore($entry->getKey()),
            ]);
    }

    /**
     * The colors a genre or theme is drawn with.
     *
     * @return ContributionField[]
     */
    public static function palette(): array
    {
        $color = fn (string $column, string $name, string $help, string $startingValue) => ContributionField::column($column, $name, ContributionRisk::Medium)
            ->placeholders([$startingValue])
            ->help($help)
            ->rules(['required', 'hex_color']);

        return [
            $color('color', __('Color'), __('The main color.'), '#FFFFFF'),
            $color('background_color_1', __('Background Color 1'), __('Where the background starts.'), '#FFFFFF'),
            $color('background_color_2', __('Background Color 2'), __('Where the background ends.'), '#454F63'),
            $color('text_color_1', __('Text Color 1'), __('The color of the name.'), '#EEEEEE'),
            $color('text_color_2', __('Text Color 2'), __('The color of the description.'), '#AFAFAF'),
        ];
    }

    /**
     * The ID of a lookup on MyAnimeList, unique among the lookups of its kind.
     *
     * @param string $table
     *
     * @return ContributionField
     */
    public static function malID(string $table): ContributionField
    {
        return ContributionField::column('mal_id', __(':x ID', ['x' => 'MyAnimeList']), ContributionRisk::High)
            ->help(__('Numbers only.'))
            ->rules(fn (Model $entry) => ['nullable', 'integer', 'min:1', 'max:2147483647', Rule::unique($table, 'mal_id')->ignore($entry->getKey())]);
    }
}
