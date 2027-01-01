<?php

namespace App\Http\Requests;

use App\Enums\StickerEffect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGlyphPreferencesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            // The name of a sticker or custom emoji, or an emoji itself.
            'token' => ['bail', 'required', 'string', 'max:255', 'regex:/^[^\s<>&"\':]+$/u'],
            'isFavorite' => ['bail', 'required_without:effect', 'boolean'],
            'effect' => ['bail', 'required_without:isFavorite', 'string', Rule::in(StickerEffect::names())],
        ];
    }
}
