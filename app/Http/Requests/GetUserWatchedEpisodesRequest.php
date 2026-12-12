<?php

namespace App\Http\Requests;

use App\Enums\ViewingDatePrecision;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class GetUserWatchedEpisodesRequest extends FormRequest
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
            'model_id' => ['bail', 'nullable', 'string'],
            'model_ids' => ['bail', 'nullable', 'array', 'max:100'],
            'model_ids.*' => ['bail', 'string'],
            'date_precision' => ['bail', 'nullable', 'integer', new EnumValue(ViewingDatePrecision::class, false)],
            'limit' => ['bail', 'integer', 'min:1', 'max:100'],
        ];
    }
}
