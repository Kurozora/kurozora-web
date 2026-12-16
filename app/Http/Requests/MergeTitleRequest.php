<?php

namespace App\Http\Requests;

use App\Models\Anime;
use App\Traits\Request\ConfirmsIdentity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeTitleRequest extends FormRequest
{
    use ConfirmsIdentity;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            ...$this->identityRules(),
            'keeper_id' => ['bail', 'required', 'integer', Rule::exists(Anime::TABLE_NAME, 'id')->whereNull('deleted_at')],
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ];
    }
}
