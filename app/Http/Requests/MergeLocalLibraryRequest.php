<?php

namespace App\Http\Requests;

use App\Enums\ImportBehavior;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;

class MergeLocalLibraryRequest extends FormRequest
{
    /**
     * The most entries a local library can bring in at once.
     *
     * @var int
     */
    const int MAX_ENTRIES = 20000;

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
            'behavior'              => ['bail', 'required', 'integer', new EnumValue(ImportBehavior::class, false)],
            'library'               => ['bail', 'required', 'array', 'min:1', 'max:' . self::MAX_ENTRIES],
            'library.*.id'          => ['bail', 'required', 'integer', 'min:1'],
            'library.*.kind'        => ['bail', 'required', 'integer', new EnumValue(UserLibraryKind::class, false)],
            'library.*.status'      => ['bail', 'required', 'integer', new EnumValue(UserLibraryStatus::class, false)],
            'library.*.startedAt'   => ['bail', 'nullable', 'integer', 'min:0'],
            'library.*.endedAt'     => ['bail', 'nullable', 'integer', 'min:0'],
            'library.*.addedAt'     => ['bail', 'nullable', 'integer', 'min:0'],
        ];
    }
}
