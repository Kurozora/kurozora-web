<?php

namespace App\Http\Requests;

use App\Enums\UserLibraryKind;
use App\Support\LibraryCard;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class GetLibraryCardRequest extends FormRequest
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
            'kind' => ['bail', 'required', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'isReset' => ['bail', 'boolean'],
            ...LibraryCard::rules(),
        ];
    }

    /**
     * The kind of the library.
     *
     * @return int
     */
    public function kind(): int
    {
        return (int) $this->validated('kind');
    }

    /**
     * The picked status, titles and numbers.
     *
     * @return array|null
     */
    public function choice(): ?array
    {
        $isRemembered = !$this->boolean('isReset') && !$this->hasAny(['status', 'titles', 'numbers']);

        return $isRemembered ? null : LibraryCard::choice($this->validated());
    }
}
