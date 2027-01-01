<?php

namespace App\Http\Requests;

use App\Enums\UserLibraryKind;
use App\Rules\ValidateLibraryStatus;
use App\Traits\Request\DatesLibraryEdits;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class AddToLibraryRequest extends FormRequest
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

        if (!$this->has('kind') && $this->has('library')) {
            $this->merge(['kind' => $this->input('library')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        $kindRule = new EnumValue(UserLibraryKind::class, false);

        return [
            'status' => ['bail', 'required', new ValidateLibraryStatus],
            'kind' => ['bail', 'required', 'integer', $kindRule],
            'library' => ['bail', 'nullable', 'integer', $kindRule],
            'model_id' => ['bail', 'string'], // TODO: - Remove in favor of model_ids
            'model_ids' => ['bail', 'array', 'max:25'],
            'model_ids.*' => ['bail', 'string'],
            'from_archive' => ['bail', 'sometimes', 'boolean'],
            ...$this->ageRules(),
        ];
    }
}
