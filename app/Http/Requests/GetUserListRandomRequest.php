<?php

namespace App\Http\Requests;

use App\Enums\UserLibraryKind;
use App\Rules\ValidateLibraryStatus;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class GetUserListRandomRequest extends FormRequest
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
            'kind' => ['bail', 'nullable', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'library' => ['bail', 'nullable', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'status' => ['bail', 'nullable', new ValidateLibraryStatus],
        ];
    }

    /**
     * The kind of titles the request names.
     *
     * @return int
     */
    public function kind(): int
    {
        $data = $this->validated();

        return (int) ($data['kind'] ?? $data['library'] ?? UserLibraryKind::Anime);
    }
}
