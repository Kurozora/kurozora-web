<?php

namespace App\Http\Requests;

use App\Enums\LibraryChange;
use App\Enums\LibraryColumn;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\MediaRating;
use App\Services\LibraryService;
use App\Traits\Request\DatesLibraryEdits;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeLibraryRequest extends FormRequest
{
    use DatesLibraryEdits;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'account' => ['bail', 'required', 'string'],
            'change' => ['bail', 'required', 'integer', new EnumValue(LibraryChange::class, false)],
            'kind' => [
                'bail',
                'required',
                'integer',
                $this->integer('change') === LibraryChange::Reminder
                    ? Rule::in(array_filter(UserLibraryKind::getValues(), LibraryColumn::Reminder()->isApplicable(...)))
                    : new EnumValue(UserLibraryKind::class, false),
            ],
            'slugs' => ['bail', 'required', 'array', 'list', 'max:' . LibraryService::CHUNK_SIZE],
            'slugs.*' => ['bail', 'required', 'string', 'max:255'],
            'value' => match ($this->integer('change')) {
                LibraryChange::Status => ['bail', 'required', 'integer', new EnumValue(UserLibraryStatus::class, false)],
                LibraryChange::Rating => ['bail', 'required', 'numeric', 'gt:' . MediaRating::MIN_RATING_VALUE, 'max:' . MediaRating::MAX_RATING_VALUE],
                LibraryChange::Removal => ['nullable'],
                default => ['bail', 'required', 'boolean'],
            },
            ...$this->ageRules(),
        ];
    }
}
