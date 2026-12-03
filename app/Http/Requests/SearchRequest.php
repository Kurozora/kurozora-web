<?php

namespace App\Http\Requests;

use App\Enums\SearchScope;
use App\Enums\SearchType;
use App\Rules\ValidateBase64;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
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
            'scope'     => ['bail', 'required', 'string', new EnumValue(SearchScope::class, false)],
            'types'     => ['bail', 'required', 'array'],
            'types.*'   => ['bail', 'required', 'string', 'distinct', new EnumValue(SearchType::class, false)],
            'query'     => ['bail', 'nullable', 'string'],
            'filter'    => ['bail', 'nullable', new ValidateBase64()],
            'sort'      => ['bail', 'nullable', new ValidateBase64()],
            'limit'     => ['bail', 'integer', 'min:1', 'max:100'],
            'page'      => ['bail', 'integer', 'min:1'],
        ];
    }
}
