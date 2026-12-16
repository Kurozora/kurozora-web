<?php

namespace App\Http\Requests;

use App\Enums\BrowseSeasonKind;
use App\Enums\SeasonOfYear;
use App\Enums\TitleType;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetBrowseSeasonRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year' => ['bail', 'required', 'integer', 'min:1917', 'max:' . (now()->year + 2)],
            'season' => ['bail', 'required', 'integer', new EnumValue(SeasonOfYear::class, false)],
            'kind' => ['bail', 'nullable', 'integer', new EnumValue(BrowseSeasonKind::class, false)],
            'mediaTypes' => ['bail', 'nullable', 'array'],
            'mediaTypes.*' => ['bail', 'integer', Rule::in(TitleType::getValues())],
        ];
    }
}
