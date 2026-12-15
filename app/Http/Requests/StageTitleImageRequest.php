<?php

namespace App\Http\Requests;

use App\Enums\MediaCollection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StageTitleImageRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'collection' => ['bail', 'required', 'string', Rule::in([MediaCollection::Poster, MediaCollection::Banner, MediaCollection::Logo, MediaCollection::Profile])],
            'image' => ['bail', 'required', 'image', 'mimes:jpeg,png,webp,avif,gif', 'max:5120'],
        ];
    }
}
