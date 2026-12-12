<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetJournalEpisodesRequest extends FormRequest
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
            'view' => ['bail', 'required', 'string', 'in:list,graph,timeline,calendar,undated'],
            'entry' => ['bail', 'required', 'string', 'size:16'],
        ];
    }
}
