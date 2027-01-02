<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetJournalRequest extends FormRequest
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
            'view' => ['bail', 'nullable', 'string', 'in:list,graph,timeline,calendar,reading'],
            'month' => ['bail', 'nullable', 'date_format:Y-m'],
        ];
    }
}
