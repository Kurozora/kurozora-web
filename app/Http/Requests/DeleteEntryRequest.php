<?php

namespace App\Http\Requests;

use App\Enums\TitleDeletionReason;
use App\Models\Episode;
use App\Models\Season;
use App\Rules\ValidateCurrentPassword;
use App\Services\ContributionService;
use BenSampo\Enum\Rules\EnumValue;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteEntryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        $entry = $this->entry();

        return [
            'reason' => ['bail', 'required', 'integer', new EnumValue(TitleDeletionReason::class, false)],
            'duplicate_of' => ['bail', 'required_if:reason,' . TitleDeletionReason::Duplicate, 'prohibited_unless:reason,' . TitleDeletionReason::Duplicate, 'array', 'max:' . ContributionService::DELETE_DUPLICATE_LIMIT],
            'duplicate_of.*' => [
                'bail',
                'integer',
                'distinct',
                Rule::notIn([$entry?->getKey()]),
                Rule::exists($entry?->getTable() ?? Season::TABLE_NAME, 'id')->whereNull('deleted_at'),
                function (string $attribute, mixed $value, Closure $fail) use ($entry) {
                    if ($entry !== null && $this->animeIDOf($entry->newQueryWithoutScopes()->find($value)) !== $this->animeIDOf($entry)) {
                        $fail(__('Pick a duplicate from the same anime.'));
                    }
                },
            ],
            'note' => ['bail', 'required', 'string', 'max:1000'],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }

    /**
     * The entry being deleted.
     *
     * @return Model|null
     */
    public function entry(): ?Model
    {
        return $this->route('manga') ?? $this->route('game') ?? $this->route('person') ?? $this->route('character') ?? $this->route('season') ?? $this->route('episode');
    }

    /**
     * The anime a season or episode belongs to.
     *
     * @param Model|null $entry
     *
     * @return int|null
     */
    private function animeIDOf(?Model $entry): ?int
    {
        return match (true) {
            $entry instanceof Season => $entry->anime_id,
            $entry instanceof Episode => $entry->season()->withoutGlobalScopes()->value('anime_id'),
            default => null,
        };
    }
}
