<?php

namespace App\Http\Requests;

use App\Enums\UserLibraryKind;
use App\Services\ProfileShowcaseService;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetLibraryCardTitlesRequest extends FormRequest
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
            'kind' => ['bail', 'required', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'status' => ['bail', 'nullable', 'integer', Rule::in(ProfileShowcaseService::STATUSES)],
            'query' => ['bail', 'nullable', 'string', 'max:255'],
            'page' => ['bail', 'integer', 'min:1'],
        ];
    }
}
