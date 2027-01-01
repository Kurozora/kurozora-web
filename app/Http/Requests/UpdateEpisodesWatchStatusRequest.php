<?php

namespace App\Http\Requests;

use App\Traits\Request\DatesLibraryEdits;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEpisodesWatchStatusRequest extends FormRequest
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
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->model_ids && is_string($this->model_ids)) {
            $this->merge(['model_ids' => explode(',', $this->model_ids)]);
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
            'model_id' => ['bail', 'required_without:model_ids', 'string'],
            'model_ids' => ['bail', 'required_without:model_id', 'array', 'max:500'],
            'model_ids.*' => ['bail', 'string'],
            'is_watched' => ['bail', 'required', 'boolean'],
            ...$this->ageRules(),
        ];
    }
}
