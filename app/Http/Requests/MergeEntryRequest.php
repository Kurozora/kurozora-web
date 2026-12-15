<?php

namespace App\Http\Requests;

use App\Models\Episode;
use App\Models\Season;
use App\Rules\ValidateCurrentPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeEntryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        $entry = $this->entry();
        $isPlan = $this->isMethod('GET');

        return [
            'keeper_id' => ['bail', 'required', 'integer', Rule::notIn([$entry?->getKey()]), Rule::exists($entry?->getTable() ?? Season::TABLE_NAME, 'id')->whereNull('deleted_at')],
        ] + ($isPlan ? [] : [
            'note' => ['bail', 'required', 'string', 'max:1000'],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ]);
    }

    /**
     * The season or episode being merged away.
     *
     * @return Season|Episode|null
     */
    public function entry(): Season|Episode|null
    {
        return $this->route('season') ?? $this->route('episode');
    }
}
