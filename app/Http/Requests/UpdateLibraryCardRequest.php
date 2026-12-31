<?php

namespace App\Http\Requests;

use App\Support\LibraryCard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLibraryCardRequest extends FormRequest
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
            'library' => ['bail', 'required', 'string', 'max:' . ShareCardRequest::MAXIMUM_LIBRARY_LENGTH, function (string $attribute, mixed $value, Closure $fail) {
                if (LibraryCard::parse($value) === null) {
                    $fail(__('validation.exists', ['attribute' => $attribute]));
                }
            }],
        ];
    }
}
