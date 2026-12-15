<?php

namespace App\Http\Requests;

use App\Models\Season;
use App\Rules\ValidateCurrentPassword;
use Illuminate\Database\Eloquent\Model;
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
     * The entry being merged away.
     *
     * @return Model|null
     */
    public function entry(): ?Model
    {
        return $this->route('manga') ?? $this->route('game') ?? $this->route('person') ?? $this->route('character') ?? $this->route('season') ?? $this->route('episode');
    }
}
