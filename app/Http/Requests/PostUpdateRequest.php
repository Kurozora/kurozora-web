<?php

namespace App\Http\Requests;

use App\Models\Post;
use App\Rules\ValidateGlyphs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostUpdateRequest extends FormRequest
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
        $glyphRule = new ValidateGlyphs($this->route('post')?->content);

        return [
            'content' => ['bail', 'required_without:body', 'string', 'min:1', Post::contentLengthRule(), $glyphRule],
            'body' => ['bail', 'nullable', 'string', Post::contentLengthRule(), $glyphRule],
            'is_nsfw' => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'is_spoiler' => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'mentions' => ['bail', 'sometimes', 'array'],
            'mentions.*.type' => ['bail', 'required', Rule::in(['anime', 'manga', 'game', 'liveaction', 'character', 'person', 'studio', 'song'])],
            'mentions.*.id' => ['bail', 'required', 'integer'],
            ...Post::spoilerRules(),
        ];
    }
}
