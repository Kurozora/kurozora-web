<?php

namespace App\Http\Requests;

use App\Models\Season;
use App\Traits\Request\ConfirmsIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeEntryRequest extends FormRequest
{
    use ConfirmsIdentity {
        after as identityAfter;
    }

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
            ...$this->identityRules(),
            'note' => ['bail', 'required', 'string', 'max:1000'],
        ]);
    }

    /**
     * The checks that run after the rules.
     *
     * @return array
     */
    public function after(): array
    {
        return $this->isMethod('GET') ? [] : $this->identityAfter();
    }

    /**
     * The entry being merged away.
     *
     * @return Model|null
     */
    public function entry(): ?Model
    {
        return $this->route('manga') ?? $this->route('game') ?? $this->route('person') ?? $this->route('character') ?? $this->route('season') ?? $this->route('episode') ?? $this->route('song');
    }
}
