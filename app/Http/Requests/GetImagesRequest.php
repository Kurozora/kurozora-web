<?php

namespace App\Http\Requests;

use App\Enums\MediaCollection;
use App\Enums\MediaType;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class GetImagesRequest extends FormRequest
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
            'type' => ['bail', 'required', 'string', new EnumValue(MediaType::class, false)],
            'collection' => ['bail', 'required', 'string', new EnumValue(MediaCollection::class, false)],
            'query' => ['bail', 'sometimes', 'nullable', 'string', 'max:255'],
            'limit' => ['bail', 'integer', 'min:1', 'max:100'],
            'cursor' => ['bail', 'string'],
        ];
    }
}
