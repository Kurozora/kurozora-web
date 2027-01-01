<?php

namespace App\Http\Requests;

use App\Models\Post;
use App\Models\PostBoard;
use App\Models\PostRecap;
use App\Rules\ValidateGlyphs;
use App\Rules\ValidatePostAttachments;
use App\Support\PostCard;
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
     * Accepts the repost field under the name app versions up to 1.16.0 send.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('is_reshare') && !$this->has('is_repost')) {
            $this->merge(['is_repost' => $this->input('is_reshare')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'content' => ['bail', 'required_without_all:body,is_repost', 'required_with:thread', 'nullable', 'string', Post::contentLengthRule(), new ValidatePostAttachments(), new ValidateGlyphs()],
            'body' => ['bail', 'required_without_all:content,is_repost', 'nullable', 'string', Post::contentLengthRule(), new ValidateGlyphs()],
            'parent_id' => ['bail', 'required_with:is_reply,is_repost', 'integer', 'exists:' . Post::TABLE_NAME . ',id'],
            'is_nsfw' => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'is_reply' => ['bail', 'required_with:parent_id', 'different:is_repost', 'integer', 'in:0,1', 'nullable'],
            'is_repost' => ['bail', 'required_with:parent_id', 'different:is_reply', 'integer', 'in:0,1', 'nullable'],
            'is_spoiler' => ['bail', 'required', 'integer', 'in:0,1', 'nullable'],
            'mentions' => ['bail', 'sometimes', 'array'],
            'mentions.*.type' => ['bail', 'required', Rule::in(['anime', 'manga', 'game', 'liveaction', 'character', 'person', 'studio', 'song'])],
            'mentions.*.id' => ['bail', 'required', 'integer'],
            'draft_id' => ['bail', 'sometimes', 'nullable', 'integer'],
            ...Post::accessRules(),
            ...Post::spoilerRules(),
            ...Post::pollRules(),
            ...PostCard::rules(),
            ...PostBoard::rules(),
            ...PostRecap::rules(),
            ...Post::threadRules(),
        ];
    }
}
