<?php

namespace App\Http\Requests;

use App\Models\FeedMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostFeedRequest extends FormRequest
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
            'content' => ['bail', 'required_without_all:body,is_reshare', 'nullable', 'string', FeedMessage::contentLengthRule()],
            'body' => ['bail', 'required_without_all:content,is_reshare', 'nullable', 'string', FeedMessage::contentLengthRule()],
            'parent_id' => ['bail', 'required_with:is_reply,is_reshare', 'integer', 'exists:' . FeedMessage::TABLE_NAME . ',id'],
            'is_nsfw' => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'is_reply' => ['bail', 'required_with:parent_id', 'different:is_reshare', 'integer', 'in:0,1', 'nullable'],
            'is_reshare' => ['bail', 'required_with:parent_id', 'different:is_reply', 'integer', 'in:0,1', 'nullable'],
            'is_spoiler' => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'mentions' => ['bail', 'sometimes', 'array'],
            'mentions.*.type' => ['bail', 'required', Rule::in(['anime', 'manga', 'game', 'character', 'person', 'studio', 'song'])],
            'mentions.*.id' => ['bail', 'required', 'integer'],
            'draft_id' => ['bail', 'sometimes', 'nullable', 'integer'],
            ...FeedMessage::accessRules(),
            ...FeedMessage::pollRules(),
        ];
    }
}
