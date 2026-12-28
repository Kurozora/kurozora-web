<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetUserPostsRequest extends FormRequest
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
            'limit' => ['bail', 'integer', 'min:1', 'max:100'],
            'filter' => ['bail', 'nullable', 'string', Rule::in(Post::PROFILE_FILTERS)],
            'sort' => ['bail', 'nullable', 'string', Rule::in(Post::PROFILE_SORTS)],
        ];
    }
}
