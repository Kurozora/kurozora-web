<?php

namespace App\Http\Requests;

use App\Models\Anime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetTitleMergePlanRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'keeper_id' => ['bail', 'required', 'integer', Rule::exists(Anime::TABLE_NAME, 'id')->whereNull('deleted_at')],
        ];
    }
}
