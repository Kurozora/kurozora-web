<?php

namespace App\Http\Requests;

use App\Enums\ViewingDatePrecision;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserWatchedEpisodesRequest extends FormRequest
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
        if ($this->ids && is_string($this->ids)) {
            $this->merge(['ids' => explode(',', $this->ids)]);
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
            'id' => ['bail', 'required_without:ids', 'integer'],
            'ids' => ['bail', 'required_without:id', 'array', 'max:100'],
            'ids.*' => ['bail', 'integer'],
            'watched_at' => ['bail', 'nullable', 'integer', 'min:0', 'max:' . (now()->timestamp + 60)],
            'date_precision' => ['bail', 'required', 'integer', new EnumValue(ViewingDatePrecision::class, false)],
        ];
    }
}
