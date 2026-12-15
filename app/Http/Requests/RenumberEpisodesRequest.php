<?php

namespace App\Http\Requests;

use App\Services\EpisodeRenumberingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RenumberEpisodesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'order' => ['bail', 'required', 'string', Rule::in([EpisodeRenumberingService::CURRENT_ORDER, EpisodeRenumberingService::AIRED_ORDER])],
            'number_overall' => ['bail', 'required', 'boolean'],
        ] + ($this->isMethod('GET') ? [] : [
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ]);
    }
}
