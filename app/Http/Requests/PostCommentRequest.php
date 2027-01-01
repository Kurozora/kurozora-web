<?php

namespace App\Http\Requests;

use App\Models\Comment;
use App\Rules\ValidateGlyphs;
use Illuminate\Foundation\Http\FormRequest;

class PostCommentRequest extends FormRequest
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
            'content' => ['bail', 'required', 'string', 'max:' . Comment::MAX_CONTENT_LENGTH, new ValidateGlyphs()],
            'position' => ['bail', 'required_without:parent_id', 'integer', 'min:0', 'max:' . Comment::MAX_POSITION],
            'is_spoiler' => ['bail', 'nullable', 'boolean'],
            'parent_id' => ['bail', 'nullable', 'integer'],
        ];
    }
}
