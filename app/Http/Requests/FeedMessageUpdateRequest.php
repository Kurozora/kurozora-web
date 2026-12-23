<?php

namespace App\Http\Requests;

use App\Models\FeedMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeedMessageUpdateRequest extends FormRequest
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
            'content'       => ['bail', 'required_without:body', 'string', 'min:1', 'max:' . FeedMessage::maxContentLength()],
            'is_nsfw'       => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'is_spoiler'    => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'mentions' => ['bail', 'sometimes', 'array'],
            'mentions.*.type' => ['bail', 'required', Rule::in(['anime', 'manga', 'game', 'character', 'person', 'studio', 'song'])],
            'mentions.*.id' => ['bail', 'required', 'integer'],
        ];
    }
}
