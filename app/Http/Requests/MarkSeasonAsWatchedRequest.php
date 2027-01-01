<?php

namespace App\Http\Requests;

use App\Traits\Request\DatesLibraryEdits;
use Illuminate\Foundation\Http\FormRequest;

class MarkSeasonAsWatchedRequest extends FormRequest
{
    use DatesLibraryEdits;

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
            'is_watched' => ['bail', 'nullable', 'boolean'],
            ...$this->ageRules(),
        ];
    }
}
