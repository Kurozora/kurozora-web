<?php

namespace App\Http\Requests;

use App\Enums\LibraryCellStyle;
use App\Enums\LibraryEmbedAppearance;
use App\Enums\LibraryEmbedLayout;
use App\Enums\LibrarySortOption;
use App\Enums\LibrarySortType;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\LibraryEmbed;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLibraryEmbedRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'kind' => ['bail', 'sometimes', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'status' => ['bail', 'sometimes', 'integer', new EnumValue(UserLibraryStatus::class, false), Rule::notIn([UserLibraryStatus::Ignored])],
            'sort_type' => ['bail', 'required_with:sort_option', 'integer', new EnumValue(LibrarySortType::class, false)],
            'sort_option' => ['bail', 'required_with:sort_type', 'integer', new EnumValue(LibrarySortOption::class, false)],
            'title_count' => ['bail', 'sometimes', 'integer', 'min:1', 'max:' . LibraryEmbed::MAXIMUM_TITLES],
            'layout' => ['bail', 'sometimes', 'integer', new EnumValue(LibraryEmbedLayout::class, false)],
            'cell_style' => ['bail', 'sometimes', 'integer', new EnumValue(LibraryCellStyle::class, false)],
            'image_column_count' => ['bail', 'sometimes', 'integer', 'min:0', 'max:' . LibraryEmbed::MAXIMUM_IMAGE_COLUMNS],
            'appearance' => ['bail', 'sometimes', 'integer', new EnumValue(LibraryEmbedAppearance::class, false)],
            'light_theme' => ['bail', 'sometimes', 'string', 'max:32'],
            'dark_theme' => ['bail', 'sometimes', 'string', 'max:32'],
            'shows_header' => ['bail', 'sometimes', 'boolean'],
            'shows_full_titles' => ['bail', 'sometimes', 'boolean'],
            'shows_progress' => ['bail', 'sometimes', 'boolean'],
            'shows_rating' => ['bail', 'sometimes', 'boolean'],
            'has_automatic_height' => ['bail', 'sometimes', 'boolean'],
            'has_transparent_background' => ['bail', 'sometimes', 'boolean'],
            'websites' => ['bail', 'sometimes', 'nullable', 'array', 'max:' . LibraryEmbed::MAXIMUM_ALLOWED_ORIGINS],
            'websites.*' => ['bail', 'string', 'max:255'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'websites.max' => __('You can add up to :x websites.', ['x' => LibraryEmbed::MAXIMUM_ALLOWED_ORIGINS]),
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param Validator $validator
     *
     * @return void
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->has('sort_type')) {
                $sortType = (int) $this->input('sort_type');
                $sortOption = (int) $this->input('sort_option');

                if (!in_array($sortOption, LibrarySortType::fromValue($sortType)->sortOptions(), true)) {
                    $validator->errors()->add('sort_option', __('Choose one of the listed sort orders.'));
                }
            }

            if ($this->has('image_column_count')) {
                $cellStyle = (int) $this->input('cell_style', $this->route('libraryEmbed')->cell_style);
                $imageColumnLimit = LibraryEmbed::imageColumnLimit($cellStyle);

                if ((int) $this->input('image_column_count') > $imageColumnLimit) {
                    $validator->errors()->add('image_column_count', __('This style shows up to :x columns.', ['x' => $imageColumnLimit]));
                }
            }

            foreach (['light_theme', 'dark_theme'] as $themeKey) {
                if ($this->has($themeKey) && LibraryEmbed::themeIdentifierFrom((string) $this->input($themeKey)) === null) {
                    $validator->errors()->add($themeKey, __('Choose one of the listed themes.'));
                }
            }

            foreach ($this->input('websites') ?? [] as $index => $website) {
                if (LibraryEmbed::originFrom($website) === null) {
                    $validator->errors()->add('websites.' . $index, __('Enter a website address, like example.com.'));
                }
            }
        });
    }
}
