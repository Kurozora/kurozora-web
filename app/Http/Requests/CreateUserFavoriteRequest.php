<?php

namespace App\Http\Requests;

use App\Enums\FavoriteKind;
use App\Traits\Request\DatesLibraryEdits;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class CreateUserFavoriteRequest extends FormRequest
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
        $kindRule = new EnumValue(FavoriteKind::class, false);

        return [
            'kind' => ['bail', 'required', 'integer', $kindRule],
            'library' => ['bail', 'nullable', 'integer', $kindRule],
            'model_id' => ['bail', 'string'],
            'model_ids' => ['bail', 'array', 'max:25'],
            'model_ids.*' => ['bail', 'string'],
            'is_favorited' => ['bail', 'nullable', 'boolean'],
            ...$this->ageRules(),
        ];
    }
}
