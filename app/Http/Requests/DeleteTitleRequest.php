<?php

namespace App\Http\Requests;

use App\Enums\TitleDeletionReason;
use App\Models\Anime;
use App\Rules\ValidateCurrentPassword;
use App\Services\ContributionService;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteTitleRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'reason' => ['bail', 'required', 'integer', new EnumValue(TitleDeletionReason::class, false)],
            'duplicate_of' => ['bail', 'required_if:reason,' . TitleDeletionReason::Duplicate, 'prohibited_unless:reason,' . TitleDeletionReason::Duplicate, 'array', 'max:' . ContributionService::DELETE_DUPLICATE_LIMIT],
            'duplicate_of.*' => ['bail', 'integer', 'distinct', Rule::notIn([$this->route('anime')?->id]), Rule::exists(Anime::TABLE_NAME, 'id')->whereNull('deleted_at')],
            'note' => ['bail', 'required', 'string', 'max:1000'],
            'password' => ['bail', 'required', new ValidateCurrentPassword],
        ];
    }
}
