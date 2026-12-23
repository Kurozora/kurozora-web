<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestAppStoreEventRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'values' => ['bail', 'required', 'array'],
        ];
    }

    /**
     * The event's values with the toggles and locales the form sends.
     *
     * @return array
     */
    public function eventValues(): array
    {
        $values = (array) $this->validated('values');

        foreach (['is_purchase_required', 'is_submitted'] as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $values;
    }
}
